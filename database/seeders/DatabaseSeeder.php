<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MasaKprs;
use App\Models\MataKuliah;
use App\Models\PresensiSivitas;
use App\Models\RencanaStudi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh. Semua akun berkata sandi: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Lane / peran ----
        User::create(['name' => 'Admin Akademik', 'email' => 'admin@kprs.test', 'password' => 'password', 'role' => 'admin_akademik', 'nim_nip' => 'ADM-001']);
        User::create(['name' => 'Koorprodi Teknik Informatika', 'email' => 'koorprodi@kprs.test', 'password' => 'password', 'role' => 'koorprodi', 'nim_nip' => 'KPR-001']);
        User::create(['name' => 'Pengurus HIMATIF', 'email' => 'himatif@kprs.test', 'password' => 'password', 'role' => 'himatif', 'nim_nip' => 'HMT-001']);

        $dw1 = User::create(['name' => 'Dosen Wali 1', 'email' => 'dosenwali1@kprs.test', 'password' => 'password', 'role' => 'dosen_wali', 'nim_nip' => 'DSN-001']);
        $dw2 = User::create(['name' => 'Dosen Wali 2', 'email' => 'dosenwali2@kprs.test', 'password' => 'password', 'role' => 'dosen_wali', 'nim_nip' => 'DSN-002']);

        $mhs = [];
        foreach (range(1, 6) as $i) {
            $mhs[$i] = User::create([
                'name' => 'Mahasiswa ' . $i,
                'email' => "mahasiswa{$i}@kprs.test",
                'password' => 'password',
                'role' => 'mahasiswa',
                'nim_nip' => '2404111000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'angkatan' => '2024',
                'dosen_wali_id' => $i <= 3 ? $dw1->id : $dw2->id,
            ]);
        }

        // ---- Mata kuliah ----
        $mk = [];
        foreach ([
            ['TIF2101', 'Pemrograman Web'], ['TIF2102', 'Basis Data'], ['TIF2103', 'Struktur Data'],
            ['TIF2104', 'Jaringan Komputer'], ['TIF2105', 'Rekayasa Perangkat Lunak'], ['TIF2106', 'Sistem Operasi'],
            ['TIF2107', 'Kecerdasan Buatan'], ['TIF2108', 'Konsep dan Perancangan Sistem'],
        ] as [$kode, $nama]) {
            $mk[$kode] = MataKuliah::create(['kode' => $kode, 'nama' => $nama, 'sks' => 3, 'semester' => 3]);
        }

        // ---- Kelas (sebagian PENUH, sebagian jadwalnya bertabrakan -> contoh kendala KPRS) ----
        $kelas = [];
        foreach ([
            ['TIF2101', 'A', 'Senin', '07:30', '10:00', 'R.201', 40, 38],
            ['TIF2101', 'B', 'Senin', '13:00', '15:30', 'R.201', 40, 40],
            ['TIF2102', 'A', 'Selasa', '07:30', '10:00', 'R.202', 40, 35],
            ['TIF2102', 'B', 'Selasa', '13:00', '15:30', 'R.202', 40, 36],
            ['TIF2103', 'A', 'Rabu', '07:30', '10:00', 'R.203', 40, 40],
            ['TIF2103', 'B', 'Rabu', '13:00', '15:30', 'R.203', 40, 30],
            ['TIF2104', 'A', 'Kamis', '07:30', '10:00', 'Lab 1', 35, 30],
            ['TIF2104', 'B', 'Senin', '13:00', '15:30', 'Lab 1', 35, 20],
            ['TIF2105', 'A', 'Jumat', '07:30', '10:00', 'R.204', 40, 39],
            ['TIF2105', 'B', 'Kamis', '13:00', '15:30', 'R.204', 40, 40],
            ['TIF2106', 'A', 'Senin', '07:30', '10:00', 'R.205', 40, 33],
            ['TIF2106', 'B', 'Rabu', '13:00', '15:30', 'R.205', 40, 35],
            ['TIF2107', 'A', 'Selasa', '10:30', '13:00', 'R.206', 40, 37],
            ['TIF2107', 'B', 'Kamis', '10:30', '13:00', 'R.206', 40, 38],
            ['TIF2108', 'A', 'Jumat', '10:30', '13:00', 'R.207', 40, 36],
            ['TIF2108', 'B', 'Jumat', '13:30', '16:00', 'R.207', 40, 40],
        ] as [$kodeMk, $nama, $hari, $mulai, $selesai, $ruang, $kuota, $terisi]) {
            $kelas[$kodeMk . $nama] = Kelas::create([
                'mata_kuliah_id' => $mk[$kodeMk]->id, 'nama_kelas' => $nama, 'hari' => $hari,
                'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'ruang' => $ruang,
                'kuota' => $kuota, 'terisi' => $terisi, 'jenis' => 'reguler',
            ]);
        }

        // ---- Masa KPRS ----
        $masa = MasaKprs::create([
            'nama' => 'KPRS Ganjil 2026/2027', 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
            'tanggal_mulai' => now()->subDays(5)->startOfDay(), 'tanggal_selesai' => now()->addDays(10)->endOfDay(),
            'status' => 'buka',
        ]);

        // ---- KRS awal + daftar presensi sivitas (awalnya sama) ----
        $krs = [
            1 => ['TIF2101A', 'TIF2102A', 'TIF2103B', 'TIF2104A'],   // ingin TIF2101B (penuh)
            2 => ['TIF2103B', 'TIF2102B', 'TIF2107A', 'TIF2105A'],
            3 => ['TIF2101A', 'TIF2102A', 'TIF2107B', 'TIF2104A'],   // ingin TIF2106A (Senin pagi, bentrok dengan TIF2101A)
            4 => ['TIF2102A', 'TIF2104B', 'TIF2107A', 'TIF2108A'],
            5 => ['TIF2101A', 'TIF2102B', 'TIF2106B', 'TIF2108A'],
            6 => ['TIF2103B', 'TIF2104A', 'TIF2105A', 'TIF2107B'],   // ingin TIF2103A (penuh)
        ];
        foreach ($krs as $i => $daftar) {
            foreach ($daftar as $kk) {
                RencanaStudi::create(['mahasiswa_id' => $mhs[$i]->id, 'masa_kprs_id' => $masa->id, 'kelas_id' => $kelas[$kk]->id, 'sumber' => 'KRS']);
                PresensiSivitas::create(['mahasiswa_id' => $mhs[$i]->id, 'masa_kprs_id' => $masa->id, 'kelas_id' => $kelas[$kk]->id]);
            }
        }
    }
}
