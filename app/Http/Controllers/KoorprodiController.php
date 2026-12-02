<?php

namespace App\Http\Controllers;

use App\Models\KeputusanPengaduan;
use App\Models\RekapPengaduan;
use App\Models\SusulanKprs;
use App\Models\KriteriaPengaduan;
use App\Models\TemplatePenolakan;
use App\Services\KprsFlow;
use App\Services\SiakadOtomatis;
use App\Support\Bpmn;
use App\Support\PengaturanKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Lane KOORPRODI: T11, T12, G2, T13, T14, T15, T34, G6, E7. */
class KoorprodiController extends Controller
{
    private const LANGKAH = ['t12', 'g2', 't13', 't14', 't15'];

    public function __construct(private KprsFlow $flow, private SiakadOtomatis $siakad)
    {
    }

    /** T11 — Menerima Data Rekapitulasi Pengaduan */
    public function rekapT11(Request $request, RekapPengaduan $rekap): RedirectResponse
    {
        DB::transaction(function () use ($request, $rekap) {
            if ($rekap->status !== 'diserahkan') {
                $this->flow->gagal('Rekapitulasi belum diserahkan HIMATIF atau sudah diterima.');
            }
            $rekap->update(['status' => 'diterima', 'diterima_at' => now(), 'diterima_oleh' => $request->user()->id]);
            KeputusanPengaduan::create(['rekap_pengaduan_id' => $rekap->id, 'koorprodi_id' => $request->user()->id, 'posisi' => 'T12']);
            $this->flow->langkahKasus($rekap->fresh()->kasus(), 'T11', $request->user(), null, null, 'T12');
        });

        return back()->with('success', 'Rekapitulasi diterima. Silakan lakukan analisis kebutuhan kelas.');
    }

    public function langkahKeputusan(Request $request, KeputusanPengaduan $keputusan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $keputusan->fresh()));

        return back()->with('success', $pesan);
    }

    /** T12 — Melakukan Filtering & Analisis Kebutuhan Kelas (TO-BE: S04 meninjau ringkasan + S05 kriteria tertulis) */
    private function t12(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T12');
        $toBe = SiakadOtomatis::aktif();
        $rules = ['analisis' => ['required', 'string', 'max:3000']];
        if ($toBe) {
            $rules['kriteria'] = ['required', 'array'];
            $rules['kriteria.*'] = ['in:ya,tidak'];
        }
        $d = $r->validate($rules);
        $upd = ['analisis' => $d['analisis'], 'analisis_at' => now()];

        if ($toBe) {
            $hasil = KriteriaPengaduan::aktifUrut()->map(fn ($kr) => [
                'id' => $kr->id, 'nama' => $kr->nama, 'terpenuhi' => ($d['kriteria'][$kr->id] ?? 'tidak') === 'ya',
            ])->all();
            $upd['kriteria_hasil'] = $hasil;
            $ok = collect($hasil)->where('terpenuhi', true)->count();
            $this->flow->langkahKeputusan($k, 'S04', $r->user(), null, 'Batas keputusan: ' . $k->rekap->batas_keputusan_at?->format('d M Y H:i'));
            $this->flow->langkahKeputusan($k, 'S05', $r->user(), null, "Kriteria terpenuhi {$ok}/" . count($hasil));
        }
        $k->update($upd);
        $this->flow->langkahKeputusan($k, 'T12', $r->user(), null, null, 'G2');

        return 'Analisis tersimpan. Silakan putuskan apakah pengaduan layak ditindaklanjuti.';
    }

    /** G2 — Apakah Pengaduan Layak Ditindaklanjuti? (Di terima → T14 | Di tolak → T13) */
    private function g2(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'G2');
        $d = $r->validate(['keputusan' => ['required', 'in:diterima,ditolak']]);
        $terima = $d['keputusan'] === 'diterima';
        $k->update(['keputusan' => $d['keputusan'], 'keputusan_at' => now()]);
        $this->flow->langkahKeputusan($k, 'G2', $r->user(), $terima ? 'Di terima' : 'Di tolak', null, $terima ? 'T14' : 'T13');

        return $terima
            ? 'Pengaduan diterima. Silakan tentukan rekomendasi buka kelas / tambah kuota.'
            : 'Pengaduan ditolak. Silakan tulis catatan penolakan.';
    }

    /** T13 — Membuat Catatan Penolakan (TO-BE: S06 penolakan dengan templat → S07/S08 notifikasi otomatis ke mahasiswa) */
    private function t13(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T13');

        if (SiakadOtomatis::aktif()) {
            $d = $r->validate([
                'template_id' => ['nullable', 'exists:template_penolakan,id'],
                'catatan_penolakan' => ['nullable', 'string', 'max:3000'],
                'alternatif_penolakan' => ['nullable', 'string', 'max:3000'],
            ]);
            $tpl = ! empty($d['template_id']) ? TemplatePenolakan::find($d['template_id']) : null;
            $alasan = trim($d['catatan_penolakan'] ?? '') ?: ($tpl?->alasan ?? '');
            $alt = trim($d['alternatif_penolakan'] ?? '') ?: ($tpl?->alternatif ?? '');
            if ($alasan === '' || $alt === '') {
                $this->flow->gagal('Alasan dan alternatif penolakan wajib diisi (pilih templat atau tulis sendiri).');
            }
            $k->update([
                'catatan_penolakan' => $alasan, 'alternatif_penolakan' => $alt, 'template_penolakan_id' => $tpl?->id,
                'catatan_penolakan_at' => now(),
            ]);
            $this->flow->langkahKeputusan($k, 'S06', $r->user(), null, "Alasan: {$alasan} | Alternatif: {$alt}");
            $this->siakad->notifikasiPenolakan($k->fresh());

            return 'Penolakan tersimpan. Siakad mengirim notifikasi penolakan & alternatif ke mahasiswa secara otomatis.';
        }

        $d = $r->validate(['catatan_penolakan' => ['required', 'string', 'max:3000']]);
        $k->update(['catatan_penolakan' => $d['catatan_penolakan'], 'catatan_penolakan_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T13', $r->user(), null, $d['catatan_penolakan'], 'T20');
        $this->flow->pesan('T13', 'T20', null, Bpmn::HIMATIF, null, 'Catatan penolakan pengaduan ' . $k->rekap->kode,
            $d['catatan_penolakan'], null, $k->rekap);

        return 'Catatan penolakan telah dikirim ke HIMATIF.';
    }

    /** T14 — Menentukan Rekomendasi Buka Kelas / Tambah Kuota */
    private function t14(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T14');
        $kelasIds = $k->rekap->pengaduan()->whereNotNull('kelas_id')->pluck('kelas_id')->unique()->values()->all();
        $r->validate(PengaturanKelas::rules($kelasIds, 'rek'));
        $rows = PengaturanKelas::ambil($r, $kelasIds, 'rek');
        if (! PengaturanKelas::adaTindakan($rows)) {
            $this->flow->gagal('Pilih minimal satu kelas untuk ditambah kuotanya atau dibuka kelas barunya.');
        }
        $k->update(['rekomendasi' => $rows, 'rekomendasi_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T14', $r->user(), null, null, 'T15');

        return 'Rekomendasi tersimpan. Silakan teruskan instruksi pengaturan kelas ke Admin Akademik.';
    }

    /** T15 — Meneruskan Instruksi Pengaturan Kelas (sequence flow ke T16 pada lane Admin) */
    private function t15(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T15');
        $k->update(['instruksi_diteruskan_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T15', $r->user(), null, null, 'T16');

        return 'Instruksi pengaturan kelas telah diteruskan ke Admin Akademik.';
    }

    /** T34 — Menilai Permohonan KPRS Susulan / Dispensasi, lalu G6 (Ya → T35 | Tidak → E7) */
    public function susulanT34(Request $request, SusulanKprs $susulan): RedirectResponse
    {
        $pesan = DB::transaction(function () use ($request, $susulan) {
            $u = $request->user();
            if ($susulan->status !== 'diajukan') {
                $this->flow->gagal('Permohonan ini sudah dinilai.');
            }
            $d = $request->validate([
                'keputusan' => ['required', 'in:disetujui,ditolak'],
                'catatan_penilaian' => ['nullable', 'string', 'max:2000'],
            ]);
            $p = $susulan->pengajuan;
            $setuju = $d['keputusan'] === 'disetujui';

            $susulan->update([
                'dinilai_oleh' => $u->id, 'catatan_penilaian' => $d['catatan_penilaian'] ?? null,
                'keputusan' => $d['keputusan'], 'dinilai_at' => now(), 'status' => $setuju ? 'disetujui' : 'ditolak',
            ]);
            $this->flow->log('T34', $p, $u, null, $d['catatan_penilaian'] ?? null);
            $this->flow->log('G6', $p, $u, $setuju ? 'Ya' : 'Tidak');

            if ($setuju) {
                $p->update(['posisi' => 'T35']);

                return 'Permohonan disetujui. Admin Akademik akan membuka akses susulan dan memvalidasi KPRS.';
            }

            $this->flow->log('E7', $p, $u);
            $p->update(['validasi_status' => 'tidak_tervalidasi', 'status' => 'selesai', 'akhir_kode' => 'E7', 'selesai_at' => now()]);

            return 'Permohonan ditolak. KPRS tidak tervalidasi dan perubahan tidak berlaku.';
        });

        return back()->with('success', $pesan);
    }
}
