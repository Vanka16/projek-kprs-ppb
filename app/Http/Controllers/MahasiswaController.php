<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\Pengaduan;
use App\Models\Perwalian;
use App\Models\PresensiSivitas;
use App\Models\RencanaStudi;
use App\Services\KprsFlow;
use App\Services\SiakadOtomatis;
use App\Support\Bpmn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Lane MAHASISWA: E1, T1, T4, G1, T5, T6, T8, T23, T24, T25, G4, T26, T28, T30, E3 (G3 otomatis). */
class MahasiswaController extends Controller
{
    private const LANGKAH = ['t1', 't4', 'g1', 't5', 't6', 't8', 't23', 't24', 's02', 't25', 't26', 't28', 't30'];

    public function __construct(private KprsFlow $flow, private SiakadOtomatis $siakad)
    {
    }

    public function index(Request $request)
    {
        return view('mahasiswa.index', [
            'daftar' => KprsPengajuan::with(['kelasTujuan.mataKuliah', 'masa'])
                ->where('mahasiswa_id', $request->user()->id)->latest('id')->get(),
            'masa' => MasaKprs::aktif(),
        ]);
    }

    public function create()
    {
        return view('mahasiswa.create', [
            'masa' => MasaKprs::aktif(),
            'kelas' => Kelas::with('mataKuliah')->orderBy('mata_kuliah_id')->orderBy('nama_kelas')->get(),
        ]);
    }

    public function krs(Request $request)
    {
        $u = $request->user();
        $masa = MasaKprs::aktif() ?? MasaKprs::latest('tanggal_mulai')->first();

        return view('mahasiswa.krs', [
            'masa' => $masa,
            'rencana' => $masa ? RencanaStudi::with('kelas.mataKuliah')->where('mahasiswa_id', $u->id)->where('masa_kprs_id', $masa->id)->get() : collect(),
            'presensi' => $masa ? PresensiSivitas::with('kelas.mataKuliah')->where('mahasiswa_id', $u->id)->where('masa_kprs_id', $masa->id)->get() : collect(),
        ]);
    }

    /** E1 — Mengalami Kendala KRS & Perlu Perubahan KPRS (Bentrok / Kelas Penuh) */
    public function store(Request $request): RedirectResponse
    {
        $u = $request->user();
        $masa = MasaKprs::aktif();
        $this->flow->wajibMasaTerbuka($masa);
        if (! $u->dosen_wali_id) {
            $this->flow->gagal('Akun Anda belum memiliki Dosen Wali. Hubungi Admin Akademik.');
        }

        $d = $request->validate([
            'jenis_kendala' => ['required', 'in:bentrok,kelas_penuh'],
            'kelas_tujuan_id' => ['required', 'exists:kelas,id'],
            'mk_bentrok' => ['nullable', 'string', 'max:255', 'required_if:jenis_kendala,bentrok'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ]);

        $p = DB::transaction(function () use ($d, $u, $masa) {
            $p = KprsPengajuan::create([
                'kode' => 'TMP-' . Str::random(12),
                'mahasiswa_id' => $u->id,
                'dosen_wali_id' => $u->dosen_wali_id,
                'masa_kprs_id' => $masa->id,
                'jenis_kendala' => $d['jenis_kendala'],
                'kelas_tujuan_id' => $d['kelas_tujuan_id'],
                'mk_bentrok' => $d['mk_bentrok'] ?? null,
                'keterangan' => $d['keterangan'] ?? null,
                'posisi' => 'T1',
            ]);
            $p->update(['kode' => sprintf('KPRS-%s-%04d', now()->format('Ymd'), $p->id)]);
            $this->flow->log('E1', $p, $u, null, 'Kendala: ' . ($d['jenis_kendala'] === 'bentrok' ? 'jadwal bentrok' : 'kelas penuh'));
            if (SiakadOtomatis::aktif()) {
                // TO-BE: Mengecek Kuota & Jadwal Kelas di Siakad (snapshot kuota saat pengajuan dibuat)
                $kt = Kelas::with('mataKuliah')->find($d['kelas_tujuan_id']);
                $this->flow->log('S01', $p, $u, null, $kt ? $kt->label() . ' (' . $kt->hari . ' ' . $kt->jam() . ') — kuota ' . $kt->terisi . '/' . $kt->kuota : null);
                $p->update(['kuota_dicek_at' => now()]);
            }

            return $p;
        });

        return redirect()->route('pengajuan.show', $p)->with('success', 'Pengajuan dibuat. Langkah berikutnya: lakukan perwalian dengan Dosen Wali.');
    }

    public function langkah(Request $request, KprsPengajuan $pengajuan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH, true), 404);
        abort_unless($pengajuan->mahasiswa_id === $request->user()->id, 403);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $pengajuan->fresh()));

        return redirect()->route('pengajuan.show', $pengajuan)->with('success', $pesan);
    }

    /** T1 — Melakukan Perwalian dengan Dosen Wali (Offline / Online) */
    private function t1(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T1');
        $d = $r->validate([
            'mode' => ['required', 'in:offline,online'],
            'uraian' => ['required', 'string', 'max:2000'],
        ]);
        Perwalian::create([
            'kprs_pengajuan_id' => $p->id, 'dosen_wali_id' => $p->dosen_wali_id,
            'mode' => $d['mode'], 'uraian' => $d['uraian'], 'diajukan_at' => now(),
        ]);
        $this->flow->log('T1', $p, $r->user(), null, 'Perwalian ' . $d['mode']);
        $this->flow->pesan('T1', 'T2', $p, Bpmn::DOSEN_WALI, $p->dosen_wali_id, 'Permohonan perwalian ' . $p->kode, $d['uraian']);
        $this->flow->posisi($p, 'T2');

        return 'Permohonan perwalian telah dikirim ke Dosen Wali.';
    }

    /** T4 — Menerima Arahan Hasil Perwalian */
    private function t4(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T4');
        $p->perwalian?->update(['arahan_diterima_at' => now()]);
        $this->flow->log('T4', $p, $r->user());
        $this->flow->posisi($p, 'G1');

        return 'Arahan diterima. Silakan cek apakah kelas yang dituju masih penuh.';
    }

    /** G1 — Apakah Kelas Masih Full Kuota? */
    private function g1(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'G1');
        $d = $r->validate(['kelas_penuh' => ['required', 'in:ya,tidak']]);
        $penuh = $d['kelas_penuh'] === 'ya';
        $p->update(['kelas_penuh' => $penuh]);
        $this->flow->log('G1', $p, $r->user(), $penuh ? 'Kelas penuh' : 'Kelas tersedia');
        $this->flow->posisi($p, $penuh ? 'T6' : 'T5');

        return $penuh
            ? 'Kelas penuh. Silakan sampaikan pengaduan awal ke HIMATIF.'
            : 'Kelas masih tersedia. Silakan isi KPRS di Siakad sesuai arahan Dosen Wali.';
    }

    /** T5 — Mengisi KPRS di Siakad Sesuai Arahan Dosen Wali  (lalu G3 → T25) */
    private function t5(Request $r, KprsPengajuan $p): string
    {
        return $this->isiKprs($r, $p, 'T5');
    }

    /** T24 — Melakukan Perubahan Mata Kuliah / Kelas (KPRS) di Siakad  (lalu G3 → T25) */
    private function t24(Request $r, KprsPengajuan $p): string
    {
        return $this->isiKprs($r, $p, 'T24');
    }

    private function isiKprs(Request $r, KprsPengajuan $p, string $kode): string
    {
        $this->flow->wajibPosisi($p, $kode);
        $this->flow->wajibMasaTerbuka($p->masa);
        $d = $r->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'kelas_lama_id' => ['nullable', 'exists:kelas,id'],
        ]);
        $lama = ! empty($d['kelas_lama_id']) ? (int) $d['kelas_lama_id'] : null;
        $this->flow->simpanKprs($p, (int) $d['kelas_id'], $lama, $kode);

        $this->flow->log($kode, $p, $r->user(), null, $p->fresh()->kelasDipilih?->label());
        $this->flow->log('G3', $p, $r->user(), null, 'KPRS tersimpan');

        if (SiakadOtomatis::aktif()) {
            // TO-BE: Siakad menyinkronkan KPRS ke presensi sivitas secara otomatis (tidak perlu cek / lapor manual)
            $this->siakad->sinkronPresensi($p->fresh());
            $this->flow->posisi($p, 'T28');

            return 'KPRS tersimpan di Siakad dan otomatis tersinkron ke presensi sivitas. Silakan ajukan KPRS ke Dosen Wali.';
        }
        $this->flow->posisi($p, 'T25');

        return 'KPRS tersimpan di Siakad. Silakan cek nama Anda di daftar presensi sivitas.';
    }

    /** T6 — Menyampaikan Pengaduan Awal ke HIMATIF */
    private function t6(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T6');
        $d = $r->validate([
            'saluran' => ['required', 'string', 'max:100'],
            'isi_pengaduan_awal' => ['required', 'string', 'max:2000'],
        ]);
        Pengaduan::create([
            'kprs_pengajuan_id' => $p->id, 'mahasiswa_id' => $p->mahasiswa_id, 'kelas_id' => $p->kelas_tujuan_id,
            'saluran' => $d['saluran'], 'isi_pengaduan_awal' => $d['isi_pengaduan_awal'], 'diajukan_at' => now(),
        ]);
        $this->flow->log('T6', $p, $r->user(), null, 'Saluran: ' . $d['saluran']);
        $this->flow->posisi($p, 'T7');

        return 'Pengaduan awal telah disampaikan ke HIMATIF.';
    }

    /** S02 — Mengisi Form Pengaduan Baku Terintegrasi Siakad (data otomatis terisi) → S03 rekap otomatis */
    private function s02(Request $r, KprsPengajuan $p): string
    {
        abort_unless(SiakadOtomatis::aktif(), 404);
        $this->flow->wajibPosisi($p, 'T6');
        $d = $r->validate([
            'mk_bentrok' => ['nullable', 'string', 'max:255', $p->jenis_kendala === 'bentrok' ? 'required' : 'nullable'],
            'alasan' => ['required', 'string', 'max:2000'],
        ]);
        $kelas = $p->kelasTujuan()->with('mataKuliah')->first();

        $g = Pengaduan::create([
            'kprs_pengajuan_id' => $p->id, 'mahasiswa_id' => $p->mahasiswa_id, 'kelas_id' => $p->kelas_tujuan_id,
            'saluran' => 'Form baku Siakad', 'isi_pengaduan_awal' => $d['alasan'], 'diajukan_at' => now(),
            // data terisi otomatis dari Siakad
            'nim' => $p->mahasiswa->nim_nip, 'kode_mk' => $kelas?->mataKuliah?->kode, 'nama_kelas' => $kelas?->nama_kelas,
            'jenis_kendala' => $p->jenis_kendala, 'mk_bentrok' => $d['mk_bentrok'] ?? $p->mk_bentrok,
            'alasan' => $d['alasan'], 'form_diisi_at' => now(), 'terintegrasi' => true,
        ]);
        $this->flow->log('S02', $p, $r->user(), null, 'Data otomatis terisi dari Siakad');
        $this->siakad->rekapkan($g->load('pengajuan'));

        return 'Pengaduan terkirim lewat form baku Siakad dan otomatis direkap per kelas untuk Koorprodi.';
    }

    /** T8 — Menerima & Mengisi Form Pengaduan Kendala */
    private function t8(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T8');
        $d = $r->validate([
            'nim' => ['required', 'string', 'max:30'],
            'kode_mk' => ['required', 'string', 'max:20'],
            'nama_kelas' => ['required', 'string', 'max:10'],
            'jenis_kendala' => ['required', 'in:bentrok,kelas_penuh'],
            'mk_bentrok' => ['nullable', 'string', 'max:255', 'required_if:jenis_kendala,bentrok'],
            'alasan' => ['required', 'string', 'max:2000'],
        ]);
        $p->pengaduan->update($d + ['form_diisi_at' => now()]);
        $this->flow->log('T8', $p, $r->user());
        $this->flow->posisi($p, 'T9');

        return 'Form pengaduan terkirim ke HIMATIF untuk direkap.';
    }

    /** T23 — Menerima Pengumuman Hasil Pengaturan Kelas */
    private function t23(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T23');
        $this->flow->log('T23', $p, $r->user());
        $this->flow->posisi($p, 'T24');

        return 'Pengumuman diterima. Silakan ubah mata kuliah / kelas (KPRS) di Siakad.';
    }

    /** T25 — Mengecek Nama pada Daftar Presensi Sivitas, lalu G4 */
    private function t25(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T25');
        $ada = $p->kelas_dipilih_id && PresensiSivitas::where('mahasiswa_id', $p->mahasiswa_id)
            ->where('masa_kprs_id', $p->masa_kprs_id)->where('kelas_id', $p->kelas_dipilih_id)->exists();

        $this->flow->log('T25', $p, $r->user());
        $this->flow->log('G4', $p, $r->user(), $ada ? 'Nama sudah terdaftar' : 'Nama belum terdaftar');
        $this->flow->posisi($p, $ada ? 'T28' : 'T26');

        return $ada
            ? 'Nama Anda sudah ada di presensi sivitas. Silakan ajukan KPRS ke Dosen Wali untuk divalidasi.'
            : 'Nama Anda belum ada di presensi sivitas. Silakan lapor ke Admin dan tunggu pembaruan.';
    }

    /** T26 — Melapor ke Admin & Menunggu Pembaruan Presensi (→ kembali ke T25; message ke T27) */
    private function t26(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T26');
        $d = $r->validate(['catatan_laporan' => ['nullable', 'string', 'max:1000']]);

        if (! $p->laporanPresensiMenunggu()) {
            $p->update([
                'laporan_presensi_at' => now(),
                'presensi_disinkron_at' => null,
                'catatan_laporan' => $d['catatan_laporan'] ?? null,
            ]);
            $this->flow->pesan('T26', 'T27', $p, Bpmn::ADMIN, null,
                'Laporan presensi belum terupdate — ' . $p->kode, $d['catatan_laporan'] ?? 'Nama saya belum muncul di daftar presensi sivitas.');
        }
        $this->flow->log('T26', $p, $r->user(), null, $d['catatan_laporan'] ?? null);
        $this->flow->posisi($p, 'T25');

        return 'Laporan terkirim ke Admin. Cek ulang nama Anda setelah presensi diperbarui.';
    }

    /** T28 — Mengajukan KPRS ke Dosen Wali untuk Validasi (message ke T29) */
    private function t28(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T28');
        $this->flow->wajibMasaTerbuka($p->masa);
        $p->update(['diajukan_validasi_at' => now()]);
        $this->flow->log('T28', $p, $r->user());
        $this->flow->pesan('T28', 'T29', $p, Bpmn::DOSEN_WALI, $p->dosen_wali_id, 'Pengajuan validasi KPRS ' . $p->kode, 'Mahasiswa ' . $r->user()->name . ' mengajukan KPRS untuk divalidasi.');
        if (SiakadOtomatis::aktif()) {
            $this->siakad->notifPengajuan($p->fresh(), $r->user()); // S15/S16 (+ S20/S21 bila menindaklanjuti pengingat)
        }
        $this->flow->posisi($p, 'T29');

        return 'KPRS telah diajukan ke Dosen Wali. Menunggu hasil validasi.';
    }

    /** T30 — Menerima Hasil Validasi KPRS → E3 */
    private function t30(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T30');
        $this->flow->log('T30', $p, $r->user());
        $this->flow->log('E3', $p, $r->user());
        $p->update(['status' => 'selesai', 'akhir_kode' => 'E3', 'selesai_at' => now()]);

        return 'Selesai. KPRS Anda berhasil diajukan dan tervalidasi.';
    }
}
