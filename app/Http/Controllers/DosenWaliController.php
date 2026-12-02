<?php

namespace App\Http\Controllers;

use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\PenutupanPerwalian;
use App\Models\SusulanKprs;
use App\Services\KprsFlow;
use App\Services\SiakadOtomatis;
use App\Support\Bpmn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Lane DOSEN WALI: T2, T3, T29, T32, G5, E6, T33. */
class DosenWaliController extends Controller
{
    private const LANGKAH = ['t2', 't3', 't29'];
    private const LANGKAH_PENUTUPAN = ['t32', 't33'];
    private const TERVALIDASI = ['tervalidasi', 'tervalidasi_susulan'];

    public function __construct(private KprsFlow $flow, private SiakadOtomatis $siakad)
    {
    }

    public function bimbingan(Request $request)
    {
        $u = $request->user();

        return view('dosen_wali.bimbingan', [
            'mahasiswa' => $u->bimbingan()->orderBy('name')->get(),
            'kasus' => KprsPengajuan::with(['mahasiswa', 'kelasTujuan.mataKuliah', 'masa'])
                ->where('dosen_wali_id', $u->id)->latest('id')->get(),
        ]);
    }

    /** S22 — daftar KPRS bimbingan yang menunggu / tertunda validasi (dari Siakad) */
    public function tertunda(Request $request)
    {
        return view('dosen_wali.tertunda', [
            'tertunda' => KprsPengajuan::with(['mahasiswa', 'kelasDipilih.mataKuliah', 'masa'])
                ->where('dosen_wali_id', $request->user()->id)->where('status', 'berjalan')->where('posisi', 'T29')
                ->orderByRaw('pengingat_dikirim_at IS NULL')->get(),
            'masa' => MasaKprs::aktif(),
        ]);
    }

    public function penutupan(Request $request)
    {
        $u = $request->user();

        return view('dosen_wali.penutupan', [
            'masaList' => MasaKprs::latest('tanggal_mulai')->get(),
            'rekam' => PenutupanPerwalian::where('dosen_wali_id', $u->id)->get()->keyBy('masa_kprs_id'),
            'kasus' => KprsPengajuan::with(['mahasiswa', 'kelasTujuan.mataKuliah', 'susulan'])
                ->where('dosen_wali_id', $u->id)->get()->groupBy('masa_kprs_id'),
            'tervalidasi' => self::TERVALIDASI,
        ]);
    }

    public function langkah(Request $request, KprsPengajuan $pengajuan, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH, true), 404);
        abort_unless($pengajuan->dosen_wali_id === $request->user()->id, 403);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $pengajuan->fresh()));

        return back()->with('success', $pesan);
    }

    public function langkahPenutupan(Request $request, MasaKprs $masa, string $langkah): RedirectResponse
    {
        abort_unless(in_array($langkah, self::LANGKAH_PENUTUPAN, true), 404);

        $pesan = DB::transaction(fn () => $this->{$langkah}($request, $masa));

        return back()->with('success', $pesan);
    }

    /** T2 — Menerima Permohonan Perwalian & Meninjau Kendala KPRS */
    private function t2(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T2');
        $d = $r->validate(['catatan_tinjauan' => ['required', 'string', 'max:2000']]);
        $p->perwalian->update(['catatan_tinjauan' => $d['catatan_tinjauan'], 'ditinjau_at' => now()]);
        $this->flow->log('T2', $p, $r->user(), null, $d['catatan_tinjauan']);
        if (SiakadOtomatis::aktif()) {
            // TO-BE: meninjau kuota kelas & status KPRS mahasiswa langsung di Siakad
            $kt = $p->kelasTujuan()->with('mataKuliah')->first();
            $krs = \App\Models\RencanaStudi::where('mahasiswa_id', $p->mahasiswa_id)->where('masa_kprs_id', $p->masa_kprs_id)->count();
            $p->perwalian->update(['catatan_tinjauan' => $d['catatan_tinjauan'] . "\n[Siakad] " . ($kt ? $kt->label() . ' kuota ' . $kt->terisi . '/' . $kt->kuota : '-') . '; KRS mahasiswa: ' . $krs . ' kelas; status KPRS: ' . $p->validasi_status]);
        }
        $this->flow->posisi($p, 'T3');

        return 'Peninjauan tersimpan. Silakan berikan arahan / solusi perwalian.';
    }

    /** T3 — Memberikan Arahan / Solusi Perwalian (message ke T4) */
    private function t3(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T3');
        $d = $r->validate(['arahan' => ['required', 'string', 'max:2000']]);
        $p->perwalian->update(['arahan' => $d['arahan'], 'arahan_dikirim_at' => now()]);
        $this->flow->log('T3', $p, $r->user(), null, $d['arahan']);
        $this->flow->pesan('T3', 'T4', $p, Bpmn::MAHASISWA, $p->mahasiswa_id, 'Arahan hasil perwalian ' . $p->kode, $d['arahan']);
        $this->flow->posisi($p, 'T4');

        return 'Arahan perwalian telah dikirim ke mahasiswa.';
    }

    /** T29 — Memvalidasi KPRS Mahasiswa (message ke T30) */
    private function t29(Request $r, KprsPengajuan $p): string
    {
        $this->flow->wajibPosisi($p, 'T29');
        $this->flow->wajibMasaTerbuka($p->masa);
        $p->update(['validasi_status' => 'tervalidasi', 'divalidasi_at' => now(), 'divalidasi_oleh' => $r->user()->id]);
        $this->flow->log('T29', $p, $r->user());
        if (SiakadOtomatis::aktif()) {
            $this->siakad->tindakLanjutValidasi($p, $r->user()); // S22/S23 bila validasi tertunda ditindaklanjuti
        }
        $this->flow->pesan('T29', 'T30', $p, Bpmn::MAHASISWA, $p->mahasiswa_id, 'KPRS ' . $p->kode . ' telah divalidasi', 'Dosen Wali telah memvalidasi KPRS Anda.');
        $this->flow->posisi($p, 'T30');

        return 'KPRS berhasil divalidasi dan hasilnya dikirim ke mahasiswa.';
    }

    /** T32 — Menerima Informasi Penutupan KPRS & Mengecek Status Validasi, lalu G5 */
    private function t32(Request $r, MasaKprs $masa): string
    {
        $u = $r->user();
        if (! $masa->isDitutup()) {
            $this->flow->gagal('Masa KPRS belum ditutup oleh Admin Akademik.');
        }
        if (PenutupanPerwalian::where('masa_kprs_id', $masa->id)->where('dosen_wali_id', $u->id)->exists()) {
            $this->flow->gagal('Pengecekan status validasi untuk masa KPRS ini sudah dilakukan.');
        }

        $belum = KprsPengajuan::where('dosen_wali_id', $u->id)->where('masa_kprs_id', $masa->id)
            ->whereNotIn('validasi_status', self::TERVALIDASI)->count();
        $semua = $belum === 0;

        $rec = PenutupanPerwalian::create([
            'masa_kprs_id' => $masa->id, 'dosen_wali_id' => $u->id,
            'informasi_diterima_at' => now(), 'semua_tervalidasi' => $semua,
            'perwalian_selesai_at' => $semua ? now() : null,
        ]);

        $this->flow->log('T32', null, $u, null, null, $masa);
        $this->flow->log('G5', null, $u, $semua ? 'Ya' : 'Tidak', $belum . ' KPRS bimbingan belum tervalidasi', $masa);
        if ($semua) {
            $this->flow->log('E6', null, $u, null, null, $masa);

            return 'Seluruh KPRS bimbingan sudah tervalidasi. Perwalian KPRS selesai.';
        }

        return "G5: Tidak ({$belum} KPRS bimbingan belum tervalidasi) → T33 Mengajukan KPRS Susulan / Dispensasi ke Koorprodi.";
    }

    /** T33 — Mengajukan KPRS Susulan / Dispensasi ke Koorprodi (message ke T34) */
    private function t33(Request $r, MasaKprs $masa): string
    {
        $u = $r->user();
        $rec = PenutupanPerwalian::where('masa_kprs_id', $masa->id)->where('dosen_wali_id', $u->id)->first();
        if (! $rec || $rec->semua_tervalidasi) {
            $this->flow->gagal('Pengajuan susulan hanya diperlukan jika masih ada KPRS bimbingan yang belum tervalidasi.');
        }

        $d = $r->validate([
            'kasus_ids' => ['required', 'array', 'min:1'],
            'kasus_ids.*' => ['integer'],
            'alasan' => ['required', 'string', 'max:2000'],
        ]);

        $kasus = KprsPengajuan::where('dosen_wali_id', $u->id)->where('masa_kprs_id', $masa->id)
            ->whereIn('id', $d['kasus_ids'])->whereNotIn('validasi_status', self::TERVALIDASI)
            ->whereDoesntHave('susulan')->get();
        if ($kasus->isEmpty()) {
            $this->flow->gagal('Tidak ada KPRS yang memenuhi syarat untuk diajukan susulan.');
        }

        foreach ($kasus as $p) {
            SusulanKprs::create([
                'kprs_pengajuan_id' => $p->id, 'masa_kprs_id' => $masa->id, 'diajukan_oleh' => $u->id,
                'alasan' => $d['alasan'], 'diajukan_at' => now(),
            ]);
            $p->update(['posisi' => 'T34', 'status' => 'berjalan', 'akhir_kode' => null]);
            $this->flow->log('T33', $p, $u, null, $d['alasan']);
            $this->flow->pesan('T33', 'T34', $p, Bpmn::KOORPRODI, null, 'Permohonan KPRS susulan / dispensasi ' . $p->kode, $d['alasan']);
        }
        $rec->update(['susulan_diajukan_at' => now()]);

        return $kasus->count() . ' permohonan susulan / dispensasi telah dikirim ke Koorprodi.';
    }
}
