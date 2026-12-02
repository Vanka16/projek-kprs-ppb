<?php

namespace App\Http\Controllers;

use App\Models\KeputusanPengaduan;
use App\Models\KprsPengajuan;
use App\Models\Pengaduan;
use App\Models\RekapPengaduan;
use App\Services\KprsFlow;
use App\Support\Bpmn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Lane HIMATIF: T7, T9, T10, T20, T21, T22. */
class HimatifController extends Controller
{
    private const LANGKAH_KASUS = ['t7'];
    private const LANGKAH_KEPUTUSAN = ['t20', 't21', 't22'];

    public function __construct(private KprsFlow $flow)
    {
    }

    public function pengaduan()
    {
        $with = ['mahasiswa', 'kelasTujuan.mataKuliah', 'pengaduan'];

        return view('himatif.pengaduan', [
            'menungguForm' => KprsPengajuan::with($with)->where('status', 'berjalan')->where('posisi', 'T7')->get(),
            'siapRekap' => KprsPengajuan::with($with)->where('status', 'berjalan')->where('posisi', 'T9')
                ->whereHas('pengaduan', fn ($q) => $q->whereNull('rekap_pengaduan_id'))->get(),
            'semua' => Pengaduan::with(['mahasiswa', 'kelas.mataKuliah', 'pengajuan', 'rekap'])->latest('id')->get(),
        ]);
    }

    public function langkahKasus(Request $request, KprsPengajuan $pengajuan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH_KASUS, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $pengajuan->fresh()));

        return back()->with('success', $pesan);
    }

    public function langkahKeputusan(Request $request, KeputusanPengaduan $keputusan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH_KEPUTUSAN, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $keputusan->fresh()));

        return back()->with('success', $pesan);
    }

    /** S12 — Membantu Menyebarluaskan Pengumuman Hasil (Opsional) */
    public function pengumuman()
    {
        return view('himatif.pengumuman', [
            'daftar' => KeputusanPengaduan::with('rekap.pengaduan.mahasiswa')
                ->whereNotNull('notifikasi_dikirim_at')->latest('notifikasi_dikirim_at')->get(),
        ]);
    }

    public function pengumumanStore(Request $request, KeputusanPengaduan $keputusan): RedirectResponse
    {
        $d = $request->validate(['pengumuman' => ['required', 'string', 'max:2000']]);
        if (! $keputusan->notifikasi_dikirim_at) {
            $this->flow->gagal('Hasil keputusan belum diumumkan oleh Siakad.');
        }
        DB::transaction(function () use ($d, $keputusan, $request) {
            $keputusan->update(['pengumuman' => $d['pengumuman'], 'pengumuman_diteruskan_at' => now(), 'himatif_menerima_at' => now()]);
            $this->flow->langkahKeputusan($keputusan, 'S12', $request->user(), null, $d['pengumuman']);
            $this->flow->langkahKeputusan($keputusan, 'S13', $request->user());
            foreach ($keputusan->kasus() as $p) {
                $this->flow->pesan('S12', 'S11', $p, Bpmn::MAHASISWA, $p->mahasiswa_id, 'Pengumuman dari HIMATIF', $d['pengumuman']);
            }
        });

        return back()->with('success', 'Pengumuman disebarluaskan ke mahasiswa terkait.');
    }

    /** T7 — Menerima Pengaduan & Membagikan Form Pengaduan */
    private function t7(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T7');
        $p->pengaduan->update([
            'diterima_himatif_at' => now(), 'form_dibagikan_at' => now(), 'form_dibagikan_oleh' => $r->user()->id,
        ]);
        $this->flow->log('T7', $p, $r->user());
        $this->flow->posisi($p, 'T8');

        return 'Pengaduan diterima dan form pengaduan telah dibagikan ke mahasiswa.';
    }

    /** T9 — Mengumpulkan & Merekap Data Form Pengaduan (data object: File Rekapitulasi Pengaduan) */
    public function rekapStore(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'pengaduan_ids' => ['required', 'array', 'min:1'],
            'pengaduan_ids.*' => ['integer'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $rekap = DB::transaction(function () use ($d, $request) {
            $ids = array_unique($d['pengaduan_ids']);
            $pengaduan = Pengaduan::with(['pengajuan', 'mahasiswa', 'kelas.mataKuliah'])
                ->whereIn('id', $ids)->whereNull('rekap_pengaduan_id')
                ->whereHas('pengajuan', fn ($q) => $q->where('status', 'berjalan')->where('posisi', 'T9'))->get();
            if ($pengaduan->count() !== count($ids)) {
                $this->flow->gagal('Sebagian form pengaduan belum diisi mahasiswa atau sudah direkap.');
            }

            $rekap = RekapPengaduan::create([
                'kode' => 'TMP-' . uniqid(), 'dibuat_oleh' => $request->user()->id,
                'catatan' => $d['catatan'] ?? null, 'status' => 'disusun', 'disusun_at' => now(),
            ]);
            $kode = sprintf('REKAP-%s-%03d', now()->format('Ymd'), $rekap->id);

            $fh = fopen('php://temp', 'r+');
            fputcsv($fh, ['Kode Kasus', 'NIM', 'Nama', 'Kode MK', 'Nama MK', 'Kelas', 'Jenis Kendala', 'MK Bentrok', 'Alasan', 'Saluran Pengaduan Awal', 'Form Diisi'], ',', '"', '\\');
            foreach ($pengaduan as $g) {
                fputcsv($fh, [
                    $g->pengajuan->kode, $g->nim, $g->mahasiswa->name, $g->kode_mk, $g->kelas?->mataKuliah?->nama,
                    $g->nama_kelas, $g->jenis_kendala, $g->mk_bentrok, $g->alasan, $g->saluran, $g->form_diisi_at?->format('Y-m-d H:i'),
                ], ',', '"', '\\');
            }
            rewind($fh);
            $csv = stream_get_contents($fh);
            fclose($fh);

            $path = "rekap/{$kode}.csv";
            Storage::disk('local')->put($path, $csv);
            $rekap->update(['kode' => $kode, 'file_path' => $path]);

            foreach ($pengaduan as $g) {
                $g->update(['rekap_pengaduan_id' => $rekap->id]);
                $this->flow->log('T9', $g->pengajuan, $request->user(), null, 'Masuk file rekapitulasi ' . $kode);
                $this->flow->posisi($g->pengajuan, 'T10');
            }

            return $rekap;
        });

        return redirect()->route('rekap.show', $rekap)->with('success', 'File rekapitulasi ' . $rekap->kode . ' berhasil dibuat. Silakan serahkan ke Koorprodi.');
    }

    /** T10 — Menyerahkan File Rekapitulasi Pengaduan (message ke T11) */
    public function rekapT10(Request $request, RekapPengaduan $rekap): RedirectResponse
    {
        DB::transaction(function () use ($request, $rekap) {
            if ($rekap->status !== 'disusun') {
                $this->flow->gagal('Rekapitulasi ini sudah diserahkan.');
            }
            $rekap->update(['status' => 'diserahkan', 'diserahkan_at' => now()]);
            $this->flow->langkahKasus($rekap->kasus(), 'T10', $request->user(), null, null, 'T11');
            $this->flow->pesan('T10', 'T11', null, Bpmn::KOORPRODI, null, 'File Rekapitulasi Pengaduan ' . $rekap->kode,
                $rekap->pengaduan()->count() . ' pengaduan direkap oleh HIMATIF.', null, $rekap);
        });

        return back()->with('success', 'File rekapitulasi telah diserahkan ke Koorprodi.');
    }

    /** T20 — Menerima Informasi Hasil Keputusan (jalur penolakan; TIDAK ada end event pada BPMN) */
    private function t20(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T20');
        $k->update(['himatif_menerima_at' => now(), 'status' => 'terhenti']);
        foreach ($k->kasus() as $p) {
            $this->flow->log('T20', $p, $r->user(), null, 'Pengaduan ditolak; informasi berhenti di HIMATIF');
            $p->update(['status' => 'terhenti', 'akhir_kode' => null]);
        }

        return 'Informasi penolakan telah diterima. Pengaduan ini berhenti di HIMATIF.';
    }

    /** T21 — Menerima Informasi Hasil Keputusan (dari konfirmasi T19) */
    private function t21(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T21');
        $k->update(['himatif_menerima_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T21', $r->user(), null, null, 'T22');

        return 'Informasi diterima. Silakan teruskan pengumuman hasil ke mahasiswa.';
    }

    /** T22 — Meneruskan Pengumuman Hasil ke Mahasiswa */
    private function t22(Request $r, KeputusanPengaduan $k): string
    {
        $this->flow->wajibPosisiKeputusan($k, 'T22');
        $d = $r->validate(['pengumuman' => ['required', 'string', 'max:2000']]);
        $k->update(['pengumuman' => $d['pengumuman'], 'pengumuman_diteruskan_at' => now()]);
        $this->flow->langkahKeputusan($k, 'T22', $r->user(), null, $d['pengumuman'], 'T23');
        $k->update(['status' => 'selesai']);

        return 'Pengumuman telah diteruskan ke mahasiswa.';
    }
}
