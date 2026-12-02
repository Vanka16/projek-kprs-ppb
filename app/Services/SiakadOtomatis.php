<?php

namespace App\Services;

use App\Models\KeputusanPengaduan;
use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\Pengaduan;
use App\Models\PresensiSivitas;
use App\Models\RekapPengaduan;
use App\Models\RencanaStudi;
use App\Models\User;
use App\Support\Bpmn;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lane "Sistem Informasi Akademik (Siakad)" pada pemodelan TO-BE: semua langkah yang dikerjakan sistem
 * secara otomatis (rekap, notifikasi, sinkron presensi, pengingat, penutupan masa KPRS).
 */
class SiakadOtomatis
{
    public function __construct(private KprsFlow $flow)
    {
    }

    public static function aktif(): bool
    {
        return config('kprs.mode', 'to_be') === 'to_be';
    }

    /** Aktor sistem (tercatat di jejak proses sebagai pelaku langkah otomatis). */
    public function sistem(): User
    {
        return User::firstOrCreate(
            ['email' => 'siakad@kprs.test'],
            ['name' => 'Siakad (Sistem Otomatis)', 'password' => Str::random(40), 'role' => 'siakad', 'nim_nip' => 'SYS-001']
        );
    }

    /* ---------- S03: simpan & rekap pengaduan otomatis per kelas ---------- */

    public function rekapkan(Pengaduan $g): RekapPengaduan
    {
        $sis = $this->sistem();
        $baru = false;

        $rekap = RekapPengaduan::where('otomatis', true)->where('kelas_id', $g->kelas_id)->where('status', 'diterima')
            ->whereHas('keputusan', fn ($q) => $q->where('posisi', 'T12')->where('status', 'berjalan')->whereNull('analisis'))
            ->first();

        if (! $rekap) {
            $baru = true;
            $rekap = RekapPengaduan::create([
                'kode' => 'TMP-' . uniqid(), 'dibuat_oleh' => $sis->id, 'status' => 'diterima',
                'catatan' => 'Rekap otomatis per kelas oleh Siakad',
                'disusun_at' => now(), 'diserahkan_at' => now(), 'diterima_at' => now(),
                'otomatis' => true, 'kelas_id' => $g->kelas_id,
                'batas_keputusan_at' => now()->addDays((int) config('kprs.batas_keputusan_hari', 3)),
            ]);
            $rekap->update(['kode' => sprintf('REKAP-%s-%03d', now()->format('Ymd'), $rekap->id)]);
            KeputusanPengaduan::create(['rekap_pengaduan_id' => $rekap->id, 'posisi' => 'T12']);
        }

        $g->update(['rekap_pengaduan_id' => $rekap->id]);
        $this->tulisCsv($rekap);

        $p = $g->pengajuan;
        $this->flow->log('S03', $p, $sis, null, 'Masuk rekap otomatis ' . $rekap->kode);
        $p->update(['posisi' => 'T12']);

        if ($baru) {
            $this->flow->pesan('S03', 'S04', null, Bpmn::KOORPRODI, null,
                'Ringkasan pengaduan baru — ' . $rekap->kode,
                'Siakad merekap pengaduan per kelas. Batas keputusan: ' . $rekap->batas_keputusan_at->format('d M Y H:i') . '.',
                null, $rekap);
        }

        return $rekap;
    }

    private function tulisCsv(RekapPengaduan $rekap): void
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['Kode Kasus', 'NIM', 'Nama', 'Kode MK', 'Nama MK', 'Kelas', 'Jenis Kendala', 'MK Bentrok', 'Alasan', 'Sumber', 'Form Diisi'], ',', '"', '\\');
        foreach ($rekap->pengaduan()->with(['pengajuan', 'mahasiswa', 'kelas.mataKuliah'])->get() as $g) {
            fputcsv($fh, [
                $g->pengajuan->kode, $g->nim, $g->mahasiswa->name, $g->kode_mk, $g->kelas?->mataKuliah?->nama,
                $g->nama_kelas, $g->jenis_kendala, $g->mk_bentrok, $g->alasan, $g->saluran, $g->form_diisi_at?->format('Y-m-d H:i'),
            ], ',', '"', '\\');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $path = "rekap/{$rekap->kode}.csv";
        Storage::disk('local')->put($path, $csv);
        $rekap->update(['file_path' => $path]);
    }

    /* ---------- S07/S08: notifikasi penolakan otomatis ---------- */

    public function notifikasiPenolakan(KeputusanPengaduan $k): void
    {
        $sis = $this->sistem();
        $isi = "Alasan: {$k->catatan_penolakan}\nAlternatif: {$k->alternatif_penolakan}";

        foreach ($k->kasus() as $p) {
            $this->flow->log('S07', $p, $sis, null, $isi);
            $this->flow->log('S08', $p, $sis);
            $this->flow->pesan('S07', 'S11', $p, Bpmn::MAHASISWA, $p->mahasiswa_id, 'Pengaduan ditolak — ' . $p->kode, $isi);
            $p->update(['posisi' => 'T24']); // pilih alternatif & isi KPRS
        }
        $k->update(['posisi' => 'T13', 'status' => 'selesai', 'notifikasi_dikirim_at' => now()]);
    }

    /* ---------- S09/S10: database Siakad diperbarui + notifikasi hasil otomatis ---------- */

    public function notifikasiHasilPengaturan(KeputusanPengaduan $k, string $ringkas): void
    {
        $sis = $this->sistem();

        foreach ($k->kasus() as $p) {
            $this->flow->log('S09', $p, $sis, null, $ringkas);
            $this->flow->log('S10', $p, $sis);
            $this->flow->pesan('S09', 'S11', $p, Bpmn::MAHASISWA, $p->mahasiswa_id,
                'Pengaduan disetujui — kelas sudah diatur', $ringkas . '. Silakan ubah KPRS Anda di Siakad.');
            $p->update(['posisi' => 'T24']);
        }
        $this->flow->pesan('S09', 'S12', null, Bpmn::HIMATIF, null, 'Hasil pengaduan ' . $k->rekap->kode,
            'Pengaduan disetujui: ' . $ringkas . '. Anda dapat membantu menyebarluaskan pengumuman (opsional).', null, $k->rekap);

        $k->update(['posisi' => 'T19', 'status' => 'selesai', 'konfirmasi_dikirim_at' => now(), 'notifikasi_dikirim_at' => now()]);
    }

    /* ---------- S14: sinkron presensi sivitas otomatis ---------- */

    public function sinkronPresensi(KprsPengajuan $p): void
    {
        $ids = RencanaStudi::where('mahasiswa_id', $p->mahasiswa_id)->where('masa_kprs_id', $p->masa_kprs_id)->pluck('kelas_id');

        PresensiSivitas::where('mahasiswa_id', $p->mahasiswa_id)->where('masa_kprs_id', $p->masa_kprs_id)
            ->whereNotIn('kelas_id', $ids)->delete();
        foreach ($ids as $kelasId) {
            PresensiSivitas::firstOrCreate(
                ['mahasiswa_id' => $p->mahasiswa_id, 'masa_kprs_id' => $p->masa_kprs_id, 'kelas_id' => $kelasId],
                ['disinkron_oleh' => $this->sistem()->id]
            );
        }
        $p->update(['presensi_disinkron_at' => now(), 'laporan_presensi_at' => null]);
        $this->flow->log('S14', $p, $this->sistem(), null, $ids->count() . ' kelas disinkronkan ke presensi sivitas');
    }

    /* ---------- S15/S16 + S20/S21: notifikasi pengajuan & tindak lanjut pengingat mahasiswa ---------- */

    public function notifPengajuan(KprsPengajuan $p, User $mahasiswa): void
    {
        $sis = $this->sistem();
        $this->flow->log('S15', $p, $sis);
        $this->flow->log('S16', $p, $sis);

        if ($p->pengingat_dikirim_at && ! $p->pengingat_ditindaklanjuti_at) {
            $this->flow->log('S20', $p, $mahasiswa);
            $this->flow->log('S21', $p, $mahasiswa);
            $p->update(['pengingat_ditindaklanjuti_at' => now()]);
        }
    }

    /** S22/S23: Dosen Wali memvalidasi KPRS yang tertunda setelah menerima pengingat. */
    public function tindakLanjutValidasi(KprsPengajuan $p, User $dosenWali): void
    {
        if ($p->pengingat_dikirim_at) {
            $this->flow->log('S22', $p, $dosenWali);
            $this->flow->log('S23', $p, $dosenWali);
        }
    }

    /* ---------- S17–S19: pengingat otomatis mendekati batas masa KPRS ---------- */

    public function kirimPengingat(MasaKprs $m): int
    {
        $sis = $this->sistem();
        $this->flow->log('S17', null, $sis, null, 'Batas: ' . $m->tanggal_selesai->format('d M Y H:i'), $m);

        $jumlah = 0;
        $kasus = KprsPengajuan::with('mahasiswa')->where('masa_kprs_id', $m->id)
            ->where('status', 'berjalan')->whereNotIn('validasi_status', ['tervalidasi', 'tervalidasi_susulan'])->get();

        foreach ($kasus as $p) {
            $batas = $m->tanggal_selesai->format('d M Y H:i');
            $this->flow->pesan('S18', 'S20', $p, Bpmn::MAHASISWA, $p->mahasiswa_id, 'Pengingat KPRS — batas ' . $batas,
                'KPRS ' . $p->kode . ' belum tervalidasi. Segera selesaikan pengajuan sebelum masa KPRS ditutup.');
            if ($p->posisi === 'T29') {
                $this->flow->pesan('S18', 'S22', $p, Bpmn::DOSEN_WALI, $p->dosen_wali_id, 'Pengingat validasi KPRS — batas ' . $batas,
                    'KPRS ' . $p->mahasiswa->name . ' (' . $p->kode . ') menunggu validasi Anda.');
            }
            $p->update(['pengingat_dikirim_at' => now(), 'pengingat_ditindaklanjuti_at' => null]);
            $this->flow->log('S18', $p, $sis);
            $jumlah++;
        }
        $m->update(['pengingat_dikirim_at' => now()]);
        $this->flow->log('S19', null, $sis, null, $jumlah . ' pengajuan diingatkan', $m);

        return $jumlah;
    }

    /* ---------- E4 + T31 + E5: tutup masa KPRS otomatis ---------- */

    public function tutupOtomatis(MasaKprs $m): bool
    {
        if ($m->isDitutup()) {
            return false;
        }
        $sis = $this->sistem();

        if ($m->status === 'buka') {
            $m->update(['status' => 'batas_tercapai', 'batas_waktu_tercapai_at' => now()]);
            $this->flow->log('E4', null, $sis, null, 'Batas waktu tercapai — dipicu otomatis oleh Siakad', $m);
        }
        $m->update(['status' => 'ditutup', 'ditutup_at' => now(), 'ditutup_oleh' => $sis->id]);
        $this->flow->log('T31', null, $sis, null, 'Input KPRS dikunci otomatis', $m);
        $this->flow->log('E5', null, $sis, null, null, $m);

        User::where('role', Bpmn::DOSEN_WALI)->get()->each(fn ($dw) => $this->flow->pesan(
            'T31', 'T32', null, Bpmn::DOSEN_WALI, $dw->id, 'Penutupan masa KPRS: ' . $m->nama,
            'Masa KPRS ditutup otomatis. Cek daftar KPRS bimbingan yang belum tervalidasi.', $m
        ));

        return true;
    }
}
