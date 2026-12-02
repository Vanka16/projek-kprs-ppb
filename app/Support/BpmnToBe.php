<?php

namespace App\Support;

/**
 * Elemen tambahan hasil pemodelan TO-BE "Penanganan Kendala KPRS" (Bizagi).
 * Nama elemen disalin dari berkas TO-BE_KPRS.bpm. Lane 'siakad' = tugas yang dikerjakan SISTEM secara otomatis.
 * Elemen TO-BE yang sama dengan AS-IS (mis. validasi Dosen Wali, penutupan, susulan) tetap memakai kode T/G/E lama.
 */
class BpmnToBe
{
    public const SIAKAD = 'siakad';

    public const LANE_LABEL = [
        self::SIAKAD => 'Sistem Informasi Akademik (Siakad)',
    ];

    public static function elements(): array
    {
        $e = fn (string $kode, string $nama, string $tipe, string $lane, int $tahap) => [
            'kode' => $kode, 'nama' => $nama, 'tipe' => $tipe, 'lane' => $lane, 'tahap' => $tahap,
        ];

        return [
            'S01' => $e('S01', 'Mengecek Kuota & Jadwal Kelas di Siakad', 'task', 'mahasiswa', 1),
            'S02' => $e('S02', 'Mengisi Form Pengaduan Baku Terintegrasi Siakad (Data Otomatis Terisi)', 'task', 'mahasiswa', 2),
            'S03' => $e('S03', 'Menyimpan & Merekap Pengaduan Secara Otomatis (Ringkasan per Kelas)', 'task', 'siakad', 2),
            'S04' => $e('S04', 'Meninjau Ringkasan Pengaduan di Siakad (Sesuai Batas Waktu Keputusan)', 'task', 'koorprodi', 3),
            'S05' => $e('S05', 'Menilai Kelayakan Pengaduan Berdasarkan Kriteria Tertulis', 'task', 'koorprodi', 3),
            'S06' => $e('S06', 'Membuat Penolakan dengan Templat (Alasan & Alternatif)', 'task', 'koorprodi', 3),
            'S07' => $e('S07', 'Mengirim Notifikasi Otomatis Penolakan & Alternatif ke Mahasiswa', 'task', 'siakad', 3),
            'S08' => $e('S08', 'Notifikasi Penolakan Terkirim', 'end', 'siakad', 3),
            'S09' => $e('S09', 'Memperbarui Database Siakad & Mengirim Notifikasi Otomatis Hasil Pengaturan', 'task', 'siakad', 3),
            'S10' => $e('S10', 'Notifikasi Hasil Terkirim', 'end', 'siakad', 3),
            'S11' => $e('S11', 'Menerima Notifikasi Hasil Pengaduan dari Siakad', 'task', 'mahasiswa', 4),
            'S12' => $e('S12', 'Membantu Menyebarluaskan Pengumuman Hasil (Opsional)', 'task', 'himatif', 4),
            'S13' => $e('S13', 'Pengumuman Tersebar', 'end', 'himatif', 4),
            'S14' => $e('S14', 'Menyinkronkan Data KPRS ke Presensi Sivitas Secara Otomatis', 'task', 'siakad', 5),
            'S15' => $e('S15', 'Mengirim Notifikasi Pengajuan KPRS ke Dosen Wali', 'task', 'siakad', 5),
            'S16' => $e('S16', 'Notifikasi Pengajuan Terkirim', 'end', 'siakad', 5),
            'S17' => $e('S17', 'Mendekati Batas Masa KPRS (Pengingat Otomatis)', 'start', 'siakad', 6),
            'S18' => $e('S18', 'Mengirim Pengingat Validasi KPRS & Batas Penutupan ke Mahasiswa dan Dosen Wali', 'task', 'siakad', 6),
            'S19' => $e('S19', 'Pengingat Terkirim', 'end', 'siakad', 6),
            'S20' => $e('S20', 'Menerima Pengingat & Menyelesaikan Pengajuan KPRS', 'task', 'mahasiswa', 6),
            'S21' => $e('S21', 'Pengingat Ditindaklanjuti', 'end', 'mahasiswa', 6),
            'S22' => $e('S22', 'Menerima Pengingat & Memvalidasi KPRS Bimbingan yang Tertunda', 'task', 'dosen_wali', 6),
            'S23' => $e('S23', 'Validasi Tertunda Ditindaklanjuti', 'end', 'dosen_wali', 6),
        ];
    }
}
