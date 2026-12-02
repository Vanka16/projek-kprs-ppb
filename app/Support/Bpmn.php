<?php

namespace App\Support;

/**
 * Registri elemen BPMN AS-IS "Penanganan Kendala KPRS" (Bizagi, 3 pool / 5 lane).
 * Nama elemen disalin PERSIS dari berkas .bpm; kode (T/G/E) mengikuti makalah Kelompok 5.
 * 49 elemen = 35 task + 6 gateway + 8 event; 41 sequence flow; 10 message flow.
 */
class Bpmn
{
    public const MAHASISWA = 'mahasiswa';
    public const DOSEN_WALI = 'dosen_wali';
    public const HIMATIF = 'himatif';
    public const KOORPRODI = 'koorprodi';
    public const ADMIN = 'admin_akademik';

    /** Lane (peran) => label, urut sesuai diagram */
    public static function roles(): array
    {
        return [
            self::DOSEN_WALI => 'Dosen Wali',
            self::MAHASISWA => 'Mahasiswa',
            self::HIMATIF => 'Himpunan Mahasiswa (HIMATIF)',
            self::KOORPRODI => 'Koordinator Program Studi (Koorprodi)',
            self::ADMIN => 'Admin Akademik & Sistem',
        ];
    }

    /** Pool => daftar lane */
    public static function pools(): array
    {
        return [
            'DOSEN WALI' => [self::DOSEN_WALI],
            'PEMOHON & PENGELOLA PENGADUAN' => [self::MAHASISWA, self::HIMATIF],
            'PENGELOLA AKADEMIK & SISTEM' => [self::KOORPRODI, self::ADMIN],
        ];
    }

    public static function roleLabel(?string $role): string
    {
        return self::roles()[$role] ?? BpmnToBe::LANE_LABEL[$role] ?? (string) $role;
    }

    public static function poolOf(string $role): string
    {
        foreach (self::pools() as $pool => $lanes) {
            if (in_array($role, $lanes, true)) {
                return $pool;
            }
        }
        return '';
    }

    public static function tahap(): array
    {
        return [
            1 => 'Perwalian & pengecekan kuota',
            2 => 'Pengaduan, pengisian form, rekapitulasi',
            3 => 'Keputusan Koorprodi & pengaturan di Siakad',
            4 => 'Pengumuman hasil & perubahan KPRS di Siakad',
            5 => 'Presensi sivitas & validasi KPRS',
            6 => 'Penutupan masa KPRS & KPRS susulan',
        ];
    }

    public static function element(string $kode): array
    {
        return self::elements()[$kode] ?? BpmnToBe::elements()[$kode] ?? ['kode' => $kode, 'nama' => $kode, 'tipe' => 'task', 'lane' => '', 'tahap' => 0];
    }

    public static function nama(string $kode): string
    {
        $n = self::element($kode)['nama'];
        return $n !== '' ? $n : 'Penggabung alur (tanpa nama)';
    }

    /** kode => [kode, nama, tipe(start|task|gateway|end), lane, tahap] */
    public static function elements(): array
    {
        return [
            'E1' => ['kode' => 'E1', 'nama' => 'Mengalami Kendala KRS & Perlu Perubahan KPRS (Bentrok / Kelas Penuh)', 'tipe' => 'start', 'lane' => 'mahasiswa', 'tahap' => 1],
            'T1' => ['kode' => 'T1', 'nama' => 'Melakukan Perwalian dengan Dosen Wali (Offline / Online)', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 1],
            'T2' => ['kode' => 'T2', 'nama' => 'Menerima Permohonan Perwalian & Meninjau Kendala KPRS', 'tipe' => 'task', 'lane' => 'dosen_wali', 'tahap' => 1],
            'T3' => ['kode' => 'T3', 'nama' => 'Memberikan Arahan / Solusi Perwalian', 'tipe' => 'task', 'lane' => 'dosen_wali', 'tahap' => 1],
            'T4' => ['kode' => 'T4', 'nama' => 'Menerima Arahan Hasil Perwalian', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 1],
            'G1' => ['kode' => 'G1', 'nama' => 'Apakah Kelas Masih Full Kuota?', 'tipe' => 'gateway', 'lane' => 'mahasiswa', 'tahap' => 1],
            'T5' => ['kode' => 'T5', 'nama' => 'Mengisi KPRS di Siakad Sesuai Arahan Dosen Wali', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 1],
            'T6' => ['kode' => 'T6', 'nama' => 'Menyampaikan Pengaduan Awal ke HIMATIF', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 2],
            'T7' => ['kode' => 'T7', 'nama' => 'Menerima Pengaduan & Membagikan Form Pengaduan', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 2],
            'T8' => ['kode' => 'T8', 'nama' => 'Menerima & Mengisi Form Pengaduan Kendala', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 2],
            'T9' => ['kode' => 'T9', 'nama' => 'Mengumpulkan & Merekap Data Form Pengaduan', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 2],
            'T10' => ['kode' => 'T10', 'nama' => 'Menyerahkan File Rekapitulasi Pengaduan', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 2],
            'T11' => ['kode' => 'T11', 'nama' => 'Menerima Data Rekapitulasi Pengaduan', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 3],
            'T12' => ['kode' => 'T12', 'nama' => 'Melakukan Filtering & Analisis Kebutuhan Kelas', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 3],
            'G2' => ['kode' => 'G2', 'nama' => 'Apakah Pengaduan Layak Ditindaklanjuti?', 'tipe' => 'gateway', 'lane' => 'koorprodi', 'tahap' => 3],
            'T13' => ['kode' => 'T13', 'nama' => 'Membuat Catatan Penolakan Pengaduan', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 3],
            'T14' => ['kode' => 'T14', 'nama' => 'Menentukan Rekomendasi Buka Kelas / Tambah Kuota', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 3],
            'T15' => ['kode' => 'T15', 'nama' => 'Meneruskan Instruksi Pengaturan Kelas', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 3],
            'T16' => ['kode' => 'T16', 'nama' => 'Menerima Instruksi Pengaturan Kelas', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 3],
            'T17' => ['kode' => 'T17', 'nama' => 'Melakukan Pengaturan Kuota / Kelas Baru di Siakad', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 3],
            'T18' => ['kode' => 'T18', 'nama' => 'Update Database Siakad', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 3],
            'T19' => ['kode' => 'T19', 'nama' => 'Mengirim Konfirmasi Pengaturan Selesai', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 3],
            'T20' => ['kode' => 'T20', 'nama' => 'Menerima Informasi Hasil Keputusan', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 4],
            'T21' => ['kode' => 'T21', 'nama' => 'Menerima Informasi Hasil Keputusan', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 4],
            'T22' => ['kode' => 'T22', 'nama' => 'Meneruskan Pengumuman Hasil ke Mahasiswa', 'tipe' => 'task', 'lane' => 'himatif', 'tahap' => 4],
            'T23' => ['kode' => 'T23', 'nama' => 'Menerima Pengumuman Hasil Pengaturan Kelas', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 4],
            'T24' => ['kode' => 'T24', 'nama' => 'Melakukan Perubahan Mata Kuliah / Kelas (KPRS) di Siakad', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 4],
            'G3' => ['kode' => 'G3', 'nama' => '', 'tipe' => 'gateway', 'lane' => 'mahasiswa', 'tahap' => 4],
            'T25' => ['kode' => 'T25', 'nama' => 'Mengecek Nama pada Daftar Presensi Sivitas', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 5],
            'G4' => ['kode' => 'G4', 'nama' => 'Nama Sudah Terupdate di Daftar Presensi?', 'tipe' => 'gateway', 'lane' => 'mahasiswa', 'tahap' => 5],
            'T26' => ['kode' => 'T26', 'nama' => 'Melapor ke Admin & Menunggu Pembaruan Presensi', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 5],
            'T27' => ['kode' => 'T27', 'nama' => 'Memperbarui & Sinkron Ulang Data KPRS ke Daftar Presensi Sivitas', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 5],
            'E2' => ['kode' => 'E2', 'nama' => 'Nama Terupdate di Presensi Sivitas', 'tipe' => 'end', 'lane' => 'admin_akademik', 'tahap' => 5],
            'T28' => ['kode' => 'T28', 'nama' => 'Mengajukan KPRS ke Dosen Wali untuk Validasi', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 5],
            'T29' => ['kode' => 'T29', 'nama' => 'Memvalidasi KPRS Mahasiswa', 'tipe' => 'task', 'lane' => 'dosen_wali', 'tahap' => 5],
            'T30' => ['kode' => 'T30', 'nama' => 'Menerima Hasil Validasi KPRS', 'tipe' => 'task', 'lane' => 'mahasiswa', 'tahap' => 5],
            'E3' => ['kode' => 'E3', 'nama' => 'KPRS Berhasil Diajukan & Tervalidasi', 'tipe' => 'end', 'lane' => 'mahasiswa', 'tahap' => 5],
            'E4' => ['kode' => 'E4', 'nama' => 'Masa KPRS Berakhir (Batas Waktu)', 'tipe' => 'start', 'lane' => 'admin_akademik', 'tahap' => 6],
            'T31' => ['kode' => 'T31', 'nama' => 'Menutup Masa KPRS di Siakad & Mengunci Input KPRS', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 6],
            'E5' => ['kode' => 'E5', 'nama' => 'Masa KPRS Ditutup', 'tipe' => 'end', 'lane' => 'admin_akademik', 'tahap' => 6],
            'T32' => ['kode' => 'T32', 'nama' => 'Menerima Informasi Penutupan KPRS & Mengecek Status Validasi', 'tipe' => 'task', 'lane' => 'dosen_wali', 'tahap' => 6],
            'G5' => ['kode' => 'G5', 'nama' => 'Seluruh KPRS Bimbingan Sudah Tervalidasi?', 'tipe' => 'gateway', 'lane' => 'dosen_wali', 'tahap' => 6],
            'E6' => ['kode' => 'E6', 'nama' => 'Perwalian KPRS Selesai', 'tipe' => 'end', 'lane' => 'dosen_wali', 'tahap' => 6],
            'T33' => ['kode' => 'T33', 'nama' => 'Mengajukan KPRS Susulan / Dispensasi ke Koorprodi', 'tipe' => 'task', 'lane' => 'dosen_wali', 'tahap' => 6],
            'T34' => ['kode' => 'T34', 'nama' => 'Menilai Permohonan KPRS Susulan / Dispensasi', 'tipe' => 'task', 'lane' => 'koorprodi', 'tahap' => 6],
            'G6' => ['kode' => 'G6', 'nama' => 'Permohonan Disetujui?', 'tipe' => 'gateway', 'lane' => 'koorprodi', 'tahap' => 6],
            'E7' => ['kode' => 'E7', 'nama' => 'KPRS Tidak Tervalidasi (Perubahan Tidak Berlaku)', 'tipe' => 'end', 'lane' => 'koorprodi', 'tahap' => 6],
            'T35' => ['kode' => 'T35', 'nama' => 'Membuka Akses KPRS Susulan & Memvalidasi KPRS di Siakad', 'tipe' => 'task', 'lane' => 'admin_akademik', 'tahap' => 6],
            'E8' => ['kode' => 'E8', 'nama' => 'KPRS Tervalidasi (Susulan)', 'tipe' => 'end', 'lane' => 'admin_akademik', 'tahap' => 6],
        ];
    }

    /** Sequence flow: [dari, ke, label] */
    public static function sequenceFlows(): array
    {
        return [
            ['T2', 'T3', ''],
            ['T32', 'G5', ''],
            ['G5', 'E6', 'Ya'],
            ['G5', 'T33', 'Tidak'],
            ['T6', 'T7', ''],
            ['T7', 'T8', ''],
            ['T8', 'T9', ''],
            ['T9', 'T10', ''],
            ['T21', 'T22', ''],
            ['T22', 'T23', ''],
            ['T23', 'T24', ''],
            ['E1', 'T1', ''],
            ['T1', 'T4', ''],
            ['T4', 'G1', ''],
            ['G1', 'T6', 'Ya (Kelas Full)'],
            ['G1', 'T5', 'Tidak'],
            ['T5', 'G3', ''],
            ['T24', 'G3', ''],
            ['G3', 'T25', ''],
            ['T25', 'G4', ''],
            ['G4', 'T28', 'Ya'],
            ['G4', 'T26', 'Tidak'],
            ['T26', 'T25', ''],
            ['T28', 'T30', ''],
            ['T30', 'E3', ''],
            ['T11', 'T12', ''],
            ['T12', 'G2', ''],
            ['G2', 'T13', 'Di tolak'],
            ['G2', 'T14', 'Di terima'],
            ['T14', 'T15', ''],
            ['T15', 'T16', ''],
            ['T16', 'T17', ''],
            ['T17', 'T18', ''],
            ['T18', 'T19', ''],
            ['T34', 'G6', ''],
            ['G6', 'E7', 'Tidak'],
            ['G6', 'T35', 'Ya'],
            ['T27', 'E2', ''],
            ['E4', 'T31', ''],
            ['T31', 'E5', ''],
            ['T35', 'E8', ''],
        ];
    }

    /** Message flow antarpool: [dari, ke] */
    public static function messageFlows(): array
    {
        return [
            ['T1', 'T2'],
            ['T3', 'T4'],
            ['T10', 'T11'],
            ['T13', 'T20'],
            ['T19', 'T21'],
            ['T26', 'T27'],
            ['T28', 'T29'],
            ['T29', 'T30'],
            ['T31', 'T32'],
            ['T33', 'T34'],
        ];
    }
}
