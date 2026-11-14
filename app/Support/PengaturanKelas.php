<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\KeputusanPengaduan;
use Illuminate\Http\Request;

/**
 * Rekomendasi Koorprodi (T14) dan pengaturan Admin (T17) memakai format yang sama:
 * per kelas target -> aksi: tambah_kuota | buka_kelas | tidak_ada.
 */
class PengaturanKelas
{
    public static function rules(array $kelasIds, string $prefix): array
    {
        $rules = [];
        foreach ($kelasIds as $id) {
            $p = "$prefix.$id";
            $rules["$p.aksi"] = ['required', 'in:tambah_kuota,buka_kelas,tidak_ada'];
            $rules["$p.jumlah"] = ["required_if:$p.aksi,tambah_kuota", 'nullable', 'integer', 'min:1', 'max:200'];
            $rules["$p.nama_kelas"] = ["required_if:$p.aksi,buka_kelas", 'nullable', 'string', 'max:10'];
            $rules["$p.hari"] = ["required_if:$p.aksi,buka_kelas", 'nullable', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'];
            $rules["$p.jam_mulai"] = ["required_if:$p.aksi,buka_kelas", 'nullable', 'date_format:H:i'];
            $rules["$p.jam_selesai"] = ["required_if:$p.aksi,buka_kelas", 'nullable', 'date_format:H:i'];
            $rules["$p.ruang"] = ['nullable', 'string', 'max:30'];
            $rules["$p.kuota"] = ["required_if:$p.aksi,buka_kelas", 'nullable', 'integer', 'min:1', 'max:200'];
        }

        return $rules;
    }

    /** Ambil & rapikan input yang sudah tervalidasi. */
    public static function ambil(Request $r, array $kelasIds, string $prefix): array
    {
        $out = [];
        foreach ($kelasIds as $id) {
            $row = (array) $r->input("$prefix.$id", []);
            $aksi = $row['aksi'] ?? 'tidak_ada';
            $out[$id] = match ($aksi) {
                'tambah_kuota' => ['aksi' => $aksi, 'jumlah' => (int) $row['jumlah']],
                'buka_kelas' => [
                    'aksi' => $aksi,
                    'nama_kelas' => strtoupper(trim($row['nama_kelas'])),
                    'hari' => $row['hari'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                    'ruang' => $row['ruang'] ?? null,
                    'kuota' => (int) $row['kuota'],
                ],
                default => ['aksi' => 'tidak_ada'],
            };
        }

        return $out;
    }

    public static function adaTindakan(array $rows): bool
    {
        foreach ($rows as $row) {
            if (($row['aksi'] ?? 'tidak_ada') !== 'tidak_ada') {
                return true;
            }
        }

        return false;
    }

    /** T18 Update Database Siakad: terapkan pengaturan ke tabel kelas. Mengembalikan ringkasan. */
    public static function terapkan(array $rows, KeputusanPengaduan $k): array
    {
        $ringkas = [];
        foreach ($rows as $kelasId => $row) {
            $kelas = Kelas::with('mataKuliah')->find($kelasId);
            if (! $kelas) {
                continue;
            }
            if ($row['aksi'] === 'tambah_kuota') {
                $kelas->increment('kuota', $row['jumlah']);
                $ringkas[] = $kelas->label() . ': kuota +' . $row['jumlah'];
            } elseif ($row['aksi'] === 'buka_kelas') {
                $baru = Kelas::updateOrCreate(
                    ['mata_kuliah_id' => $kelas->mata_kuliah_id, 'nama_kelas' => $row['nama_kelas']],
                    [
                        'hari' => $row['hari'], 'jam_mulai' => $row['jam_mulai'], 'jam_selesai' => $row['jam_selesai'],
                        'ruang' => $row['ruang'], 'kuota' => $row['kuota'], 'jenis' => 'baru',
                        'keputusan_pengaduan_id' => $k->id,
                    ]
                );
                $ringkas[] = 'Kelas baru ' . $kelas->mataKuliah->kode . ' ' . $baru->nama_kelas . ' (kuota ' . $row['kuota'] . ')';
            }
        }

        return $ringkas;
    }
}
