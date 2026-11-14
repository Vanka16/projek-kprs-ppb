<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KeputusanPengaduan;
use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\PesanProses;
use App\Models\ProsesLog;
use App\Models\RekapPengaduan;
use App\Models\RencanaStudi;
use App\Models\User;
use App\Support\Bpmn;
use App\Support\Langkah;
use Illuminate\Validation\ValidationException;

/**
 * Mesin alur: mencatat setiap langkah proses, pesan antarperan, dan menjaga agar
 * setiap langkah hanya dapat dikerjakan pada posisi yang benar sesuai diagram.
 */
class KprsFlow
{
    public function log(
        string $kode,
        ?KprsPengajuan $p = null,
        ?User $user = null,
        ?string $cabang = null,
        ?string $catatan = null,
        ?MasaKprs $masa = null
    ): ProsesLog {
        $el = Bpmn::element($kode);

        return ProsesLog::create([
            'kprs_pengajuan_id' => $p?->id,
            'masa_kprs_id' => $masa?->id ?? $p?->masa_kprs_id,
            'kode' => $kode,
            'nama' => Langkah::judul($kode),
            'tipe' => $el['tipe'],
            'lane' => $el['lane'],
            'user_id' => $user?->id,
            'cabang' => $cabang,
            'catatan' => $catatan,
        ]);
    }

    /** Message flow antarpool (garis biru putus-putus). */
    public function pesan(
        string $dari,
        string $ke,
        ?KprsPengajuan $p,
        string $keRole,
        ?int $keUserId,
        string $judul,
        ?string $isi = null,
        ?MasaKprs $masa = null,
        ?RekapPengaduan $rekap = null
    ): PesanProses {
        return PesanProses::create([
            'dari_kode' => $dari,
            'ke_kode' => $ke,
            'dari_role' => Bpmn::element($dari)['lane'],
            'ke_role' => $keRole,
            'ke_user_id' => $keUserId,
            'kprs_pengajuan_id' => $p?->id,
            'masa_kprs_id' => $masa?->id ?? $p?->masa_kprs_id,
            'rekap_pengaduan_id' => $rekap?->id,
            'judul' => $judul,
            'isi' => $isi,
        ]);
    }

    public function posisi(KprsPengajuan $p, string $kode): void
    {
        $p->update(['posisi' => $kode]);
    }

    public function wajibPosisi(KprsPengajuan $p, string|array $kodes): void
    {
        $kodes = (array) $kodes;
        if ($p->status !== 'berjalan' || ! in_array($p->posisi, $kodes, true)) {
            $this->gagal('Langkah "' . Langkah::judul($kodes[0]) . '" belum dapat dikerjakan pada tahap pengajuan saat ini.');
        }
    }

    public function wajibPosisiKeputusan(KeputusanPengaduan $k, string|array $kodes): void
    {
        $kodes = (array) $kodes;
        if ($k->status !== 'berjalan' || ! in_array($k->posisi, $kodes, true)) {
            $this->gagal('Langkah "' . Langkah::judul($kodes[0]) . '" belum dapat dikerjakan pada tahap rekapitulasi saat ini.');
        }
    }

    /** T31 mengunci input KPRS. */
    public function wajibMasaTerbuka(?MasaKprs $masa): void
    {
        if (! $masa || $masa->isDitutup()) {
            $this->gagal('Masa KPRS sudah ditutup: input KPRS terkunci. Jalur yang tersisa hanya KPRS susulan / dispensasi.');
        }
    }

    public function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['alur' => $pesan]);
    }

    /** Catat satu langkah pada sekumpulan kasus (tingkat rekapitulasi), lalu pindahkan posisinya. */
    public function langkahKasus(
        iterable $kasus,
        string $kode,
        ?User $u,
        ?string $cabang = null,
        ?string $catatan = null,
        ?string $posisiBaru = null
    ): void {
        foreach ($kasus as $p) {
            $this->log($kode, $p, $u, $cabang, $catatan);
            if ($posisiBaru) {
                $p->update(['posisi' => $posisiBaru]);
            }
        }
    }

    /** Catat satu langkah pada seluruh kasus dalam satu keputusan, lalu pindahkan posisinya. */
    public function langkahKeputusan(
        KeputusanPengaduan $k,
        string $kode,
        ?User $u,
        ?string $cabang = null,
        ?string $catatan = null,
        ?string $posisiBaru = null
    ): void {
        foreach ($k->kasus() as $p) {
            $this->log($kode, $p, $u, $cabang, $catatan);
            if ($posisiBaru) {
                $p->update(['posisi' => $posisiBaru]);
            }
        }
        if ($posisiBaru) {
            $k->update(['posisi' => $posisiBaru]);
        }
    }

    /**
     * T5 / T24: mahasiswa mengubah KRS/KPRS di Siakad. Siakad menolak kelas penuh dan jadwal bentrok.
     */
    public function simpanKprs(KprsPengajuan $p, int $kelasId, ?int $kelasLamaId, string $sumber): void
    {
        $kelas = Kelas::with('mataKuliah')->findOrFail($kelasId);
        $rencana = RencanaStudi::where('mahasiswa_id', $p->mahasiswa_id)
            ->where('masa_kprs_id', $p->masa_kprs_id)->get();

        if ($rencana->contains('kelas_id', $kelas->id)) {
            $this->gagal('Kelas tersebut sudah ada di KRS Anda.');
        }
        if ($kelas->isFull()) {
            $this->gagal('Siakad menolak: ' . $kelas->label() . ' sudah penuh.');
        }
        if ($kelasLamaId && ! $rencana->contains('kelas_id', $kelasLamaId)) {
            $this->gagal('Kelas yang akan diganti tidak ada di KRS Anda.');
        }

        $sisa = Kelas::with('mataKuliah')
            ->whereIn('id', $rencana->pluck('kelas_id')->reject(fn ($id) => $id === $kelasLamaId))
            ->get();

        foreach ($sisa as $k) {
            if ($k->mata_kuliah_id === $kelas->mata_kuliah_id) {
                $this->gagal('Mata kuliah ' . $kelas->mataKuliah->nama . ' sudah diambil di kelas ' . $k->nama_kelas . '. Pilih kelas tersebut pada "Kelas yang diganti".');
            }
            if ($k->bentrokDengan($kelas)) {
                $this->gagal('Jadwal bentrok dengan ' . $k->label() . ' (' . $k->hari . ' ' . $k->jam() . ').');
            }
        }

        if ($kelasLamaId) {
            RencanaStudi::where('mahasiswa_id', $p->mahasiswa_id)
                ->where('masa_kprs_id', $p->masa_kprs_id)
                ->where('kelas_id', $kelasLamaId)->delete();
            Kelas::where('id', $kelasLamaId)->where('terisi', '>', 0)->decrement('terisi');
        }

        RencanaStudi::create([
            'mahasiswa_id' => $p->mahasiswa_id,
            'masa_kprs_id' => $p->masa_kprs_id,
            'kelas_id' => $kelas->id,
            'sumber' => $sumber,
        ]);
        $kelas->increment('terisi');
        $p->update(['kelas_dipilih_id' => $kelas->id]);
    }
}
