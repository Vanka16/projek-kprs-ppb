<?php

namespace App\Support;

/**
 * Nama langkah yang ditampilkan ke pengguna. Kode internal (T1, G1, E1, ...) tidak pernah ditampilkan.
 */
class Langkah
{
    public const JUDUL = [
        'E1' => 'Pengajuan kendala KRS',
        'T1' => 'Konsultasi perwalian',
        'T2' => 'Peninjauan permohonan perwalian',
        'T3' => 'Pemberian arahan perwalian',
        'T4' => 'Penerimaan arahan perwalian',
        'G1' => 'Pengecekan kuota kelas',
        'T5' => 'Pengisian KPRS di Siakad',
        'T6' => 'Pengaduan awal ke HIMATIF',
        'T7' => 'Penerimaan pengaduan & pembagian form',
        'T8' => 'Pengisian form pengaduan',
        'T9' => 'Rekapitulasi pengaduan',
        'T10' => 'Penyerahan rekapitulasi ke Koorprodi',
        'T11' => 'Penerimaan rekapitulasi',
        'T12' => 'Analisis kebutuhan kelas',
        'G2' => 'Keputusan kelayakan pengaduan',
        'T13' => 'Catatan penolakan pengaduan',
        'T14' => 'Rekomendasi buka kelas / tambah kuota',
        'T15' => 'Instruksi pengaturan kelas',
        'T16' => 'Penerimaan instruksi pengaturan kelas',
        'T17' => 'Pengaturan kuota / kelas baru',
        'T18' => 'Pembaruan database Siakad',
        'T19' => 'Konfirmasi pengaturan selesai',
        'T20' => 'Informasi penolakan pengaduan',
        'T21' => 'Informasi hasil keputusan',
        'T22' => 'Pengumuman hasil ke mahasiswa',
        'T23' => 'Penerimaan pengumuman hasil',
        'T24' => 'Perubahan mata kuliah / kelas (KPRS)',
        'G3' => 'KPRS tersimpan',
        'T25' => 'Pengecekan nama di presensi sivitas',
        'G4' => 'Hasil pengecekan presensi',
        'T26' => 'Laporan presensi ke Admin',
        'T27' => 'Sinkronisasi presensi sivitas',
        'E2' => 'Presensi sivitas terbarui',
        'T28' => 'Pengajuan validasi KPRS',
        'T29' => 'Validasi KPRS',
        'T30' => 'Hasil validasi KPRS',
        'E3' => 'KPRS tervalidasi',
        'E4' => 'Batas waktu masa KPRS tercapai',
        'T31' => 'Penutupan masa KPRS',
        'E5' => 'Masa KPRS ditutup',
        'T32' => 'Pengecekan status validasi bimbingan',
        'G5' => 'Status validasi bimbingan',
        'E6' => 'Perwalian KPRS selesai',
        'T33' => 'Pengajuan KPRS susulan / dispensasi',
        'T34' => 'Penilaian permohonan susulan',
        'G6' => 'Keputusan permohonan susulan',
        'E7' => 'KPRS tidak tervalidasi',
        'T35' => 'Pembukaan akses susulan & validasi',
        'E8' => 'KPRS tervalidasi (susulan)',
    ];

    public static function judul(string $kode): string
    {
        return self::JUDUL[$kode] ?? BpmnToBe::elements()[$kode]['nama'] ?? $kode;
    }

    /** Tahapan yang tampil pada halaman kasus. */
    public static function tahapan(): array
    {
        return [1 => 'Perwalian', 2 => 'Pengaduan', 3 => 'Perubahan KPRS', 4 => 'Presensi', 5 => 'Validasi'];
    }

    /** Nomor tahap (1–5) dari posisi; 6 = selesai. */
    public static function tahap(string $posisi, string $status): int
    {
        if ($status === 'selesai') {
            return 6;
        }

        return match (true) {
            in_array($posisi, ['T1', 'T2', 'T3', 'T4', 'G1'], true) => 1,
            in_array($posisi, ['T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'T12', 'G2', 'T13', 'T14', 'T15', 'T16', 'T17', 'T18', 'T19', 'T20', 'T21', 'T22'], true) => 2,
            in_array($posisi, ['T5', 'T23', 'T24'], true) => 3,
            in_array($posisi, ['T25', 'T26', 'T27'], true) => 4,
            default => 5,
        };
    }
}
