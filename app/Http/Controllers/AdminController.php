<?php

namespace App\Http\Controllers;

use App\Models\KeputusanPengaduan;
use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\PresensiSivitas;
use App\Models\RencanaStudi;
use App\Models\SusulanKprs;
use App\Models\User;
use App\Services\KprsFlow;
use App\Services\SiakadOtomatis;
use App\Support\Bpmn;
use App\Support\PengaturanKelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Lane ADMIN AKADEMIK & SISTEM: T16–T19, T27, E2, E4, T31, E5, T35, E8. */
class AdminController extends Controller
{
    private const LANGKAH_KEPUTUSAN = ['t16', 't17', 't18', 't19'];
    private const LANGKAH_MASA = ['e4', 't31'];

    public function __construct(private KprsFlow $flow, private SiakadOtomatis $siakad)
    {
    }

    /* ---------------- Masa KPRS: E4, T31, E5 ---------------- */

    public function masaIndex()
    {
        return view('admin.masa', [
            'masaList' => MasaKprs::withCount('pengajuan')->latest('tanggal_mulai')->get(),
            'demo' => (bool) config('kprs.mode_demo'),
        ]);
    }

    public function masaStore(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:ganjil,genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ]);
        if (MasaKprs::aktif()) {
            $this->flow->gagal('Masih ada masa KPRS yang belum ditutup. Tutup masa KPRS yang sedang berjalan terlebih dahulu.');
        }
        MasaKprs::create($d + ['status' => 'buka']);

        return back()->with('success', 'Masa KPRS dibuat dan dibuka.');
    }

    public function masaLangkah(Request $request, MasaKprs $masa, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH_MASA, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $masa->fresh()));

        return back()->with('success', $pesan);
    }

    /** E4 — Masa KPRS Berakhir (Batas Waktu) */
    private function e4(Request $r, MasaKprs $masa): string
    {
        if ($masa->status !== 'buka') {
            $this->flow->gagal('Batas waktu hanya dapat ditandai saat masa KPRS masih dibuka.');
        }
        if ($masa->tanggal_selesai->isFuture() && ! config('kprs.mode_demo')) {
            $this->flow->gagal('Batas waktu masa KPRS (' . $masa->tanggal_selesai->format('d M Y H:i') . ') belum tercapai.');
        }
        $masa->update(['status' => 'batas_tercapai', 'batas_waktu_tercapai_at' => now()]);
        $this->flow->log('E4', null, $r->user(), null,
            $masa->tanggal_selesai->isFuture() ? 'Disimulasikan (mode demo) sebelum batas waktu' : null, $masa);

        return 'Batas waktu masa KPRS tercatat. Silakan lanjut menutup masa KPRS dan mengunci input KPRS.';
    }

    /** T31 — Menutup Masa KPRS di Siakad & Mengunci Input KPRS (→ E5; message ke T32 Dosen Wali) */
    private function t31(Request $r, MasaKprs $masa): string
    {
        if ($masa->status !== 'batas_tercapai') {
            $this->flow->gagal('Masa KPRS hanya dapat ditutup setelah batas waktu ditandai tercapai.');
        }
        $masa->update(['status' => 'ditutup', 'ditutup_at' => now(), 'ditutup_oleh' => $r->user()->id]);
        $this->flow->log('T31', null, $r->user(), null, null, $masa);
        $this->flow->log('E5', null, $r->user(), null, null, $masa);

        User::where('role', Bpmn::DOSEN_WALI)->get()->each(fn ($dw) => $this->flow->pesan(
            'T31', 'T32', null, Bpmn::DOSEN_WALI, $dw->id, 'Penutupan masa KPRS: ' . $masa->nama,
            'Masa KPRS ditutup. Cek status validasi KPRS mahasiswa bimbingan Anda.', $masa
        ));

        return 'Masa KPRS ditutup dan input KPRS terkunci. Informasi penutupan sudah dikirim ke seluruh Dosen Wali.';
    }

    /* ---------------- Pengaturan kelas: T16–T19 ---------------- */

    public function langkahKeputusan(Request $request, KeputusanPengaduan $keputusan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH_KEPUTUSAN, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $keputusan->fresh()));

        return back()->with('success', $pesan);
    }

    /** T16 — Menerima Instruksi Pengaturan Kelas */
    private function t16(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T16');
        $k->update(['instruksi_diterima_at' => now(), 'admin_id' => $r->user()->id]);
        $this->flow->langkahKeputusan($k, 'T16', $r->user(), null, null, 'T17');

        return 'Instruksi diterima. Silakan lakukan pengaturan kuota / kelas baru.';
    }

    /** T17 — Melakukan Pengaturan Kuota / Kelas Baru di Siakad */
    private function t17(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T17');
        $kelasIds = array_map('intval', array_keys($k->rekomendasi ?? []));
        $r->validate(PengaturanKelas::rules($kelasIds, 'atur'));
        $rows = PengaturanKelas::ambil($r, $kelasIds, 'atur');
        if (! PengaturanKelas::adaTindakan($rows)) {
            $this->flow->gagal('Pengaturan kosong: isi minimal satu penambahan kuota atau kelas baru.');
        }
        $k->update(['pengaturan' => $rows, 'pengaturan_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T17', $r->user(), null, null, 'T18');

        return 'Pengaturan tersimpan. Silakan perbarui database Siakad.';
    }

    /** T18 — Update Database Siakad (kuota / kelas baru benar-benar diterapkan di tabel kelas) */
    private function t18(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T18');
        $ringkas = PengaturanKelas::terapkan($k->pengaturan ?? [], $k);
        $k->update(['database_diupdate_at' => now()]);
        $toBe = SiakadOtomatis::aktif();
        $this->flow->langkahKeputusan($k, 'T18', $r->user(), null, implode('; ', $ringkas), $toBe ? null : 'T19');
        if ($toBe) {
            // TO-BE: Siakad memperbarui database & mengirim notifikasi hasil otomatis (tanpa T19–T22 manual)
            $this->siakad->notifikasiHasilPengaturan($k->fresh(), implode('; ', $ringkas));

            return 'Database Siakad diperbarui: ' . implode('; ', $ringkas) . '. Notifikasi hasil terkirim otomatis ke mahasiswa.';
        }

        return 'Database Siakad diperbarui: ' . implode('; ', $ringkas) . '.';
    }

    /** T19 — Mengirim Konfirmasi Pengaturan Selesai (message ke T21 HIMATIF) */
    private function t19(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T19');
        $k->update(['konfirmasi_dikirim_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T19', $r->user(), null, null, 'T21');
        $this->flow->pesan('T19', 'T21', null, Bpmn::HIMATIF, null, 'Konfirmasi pengaturan kelas selesai — ' . $k->rekap->kode,
            'Pengaturan kuota / kelas baru telah diperbarui di Siakad.', null, $k->rekap);

        return 'Konfirmasi pengaturan selesai telah dikirim ke HIMATIF.';
    }

    /* ---------------- Presensi sivitas: T27, E2 ---------------- */

    public function presensiIndex()
    {
        return view('admin.presensi', [
            'menunggu' => KprsPengajuan::with(['mahasiswa', 'kelasDipilih.mataKuliah'])
                ->whereNotNull('laporan_presensi_at')->whereNull('presensi_disinkron_at')->get(),
            'selesai' => KprsPengajuan::with(['mahasiswa', 'kelasDipilih.mataKuliah'])
                ->whereNotNull('presensi_disinkron_at')->latest('presensi_disinkron_at')->limit(20)->get(),
        ]);
    }

    /** T27 — Memperbarui & Sinkron Ulang Data KPRS ke Daftar Presensi Sivitas → E2 */
    public function presensiT27(Request $request, KprsPengajuan $pengajuan): RedirectResponse
    {
        DB::transaction(function () use ($request, $pengajuan) {
            if (! $pengajuan->laporanPresensiMenunggu()) {
                $this->flow->gagal('Tidak ada laporan presensi yang menunggu untuk pengajuan ini.');
            }
            $u = $request->user();
            $ids = RencanaStudi::where('mahasiswa_id', $pengajuan->mahasiswa_id)
                ->where('masa_kprs_id', $pengajuan->masa_kprs_id)->pluck('kelas_id');

            PresensiSivitas::where('mahasiswa_id', $pengajuan->mahasiswa_id)
                ->where('masa_kprs_id', $pengajuan->masa_kprs_id)->whereNotIn('kelas_id', $ids)->delete();
            foreach ($ids as $kelasId) {
                PresensiSivitas::firstOrCreate(
                    ['mahasiswa_id' => $pengajuan->mahasiswa_id, 'masa_kprs_id' => $pengajuan->masa_kprs_id, 'kelas_id' => $kelasId],
                    ['disinkron_oleh' => $u->id]
                );
            }
            $pengajuan->update(['presensi_disinkron_at' => now(), 'laporan_presensi_at' => null]);
            $this->flow->log('T27', $pengajuan, $u);
            $this->flow->log('E2', $pengajuan, $u);
        });

        return back()->with('success', 'Presensi sivitas berhasil disinkronkan. Mahasiswa dapat mengecek ulang namanya.');
    }

    /* ---------------- KPRS susulan: T35, E8 ---------------- */

    /** T35 — Membuka Akses KPRS Susulan & Memvalidasi KPRS di Siakad → E8 */
    public function susulanT35(Request $request, SusulanKprs $susulan): RedirectResponse
    {
        DB::transaction(function () use ($request, $susulan) {
            $u = $request->user();
            if ($susulan->status !== 'disetujui') {
                $this->flow->gagal('Akses susulan hanya dapat dibuka untuk permohonan yang telah disetujui Koorprodi.');
            }
            $p = $susulan->pengajuan;
            $susulan->update(['akses_dibuka_at' => now(), 'divalidasi_oleh' => $u->id, 'status' => 'selesai']);
            $this->flow->log('T35', $p, $u);
            $this->flow->log('E8', $p, $u);
            $p->update([
                'validasi_status' => 'tervalidasi_susulan', 'divalidasi_at' => now(), 'divalidasi_oleh' => $u->id,
                'status' => 'selesai', 'akhir_kode' => 'E8', 'selesai_at' => now(),
            ]);
        });

        return back()->with('success', 'Akses susulan dibuka dan KPRS berhasil divalidasi.');
    }
}
