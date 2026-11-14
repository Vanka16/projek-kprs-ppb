<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'mata_kuliah_id', 'nama_kelas', 'hari', 'jam_mulai', 'jam_selesai',
        'ruang', 'kuota', 'terisi', 'jenis', 'keputusan_pengaduan_id',
    ];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    public function sisa(): int
    {
        return max(0, (int) $this->kuota - (int) $this->terisi);
    }

    public function isFull(): bool
    {
        return (int) $this->terisi >= (int) $this->kuota;
    }

    public function jam(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . '–' . substr((string) $this->jam_selesai, 0, 5);
    }

    public function label(): string
    {
        $mk = $this->mataKuliah;
        return ($mk ? $mk->kode . ' ' . $mk->nama : 'MK') . ' — Kelas ' . $this->nama_kelas;
    }

    public function labelLengkap(): string
    {
        return $this->label() . ' (' . $this->hari . ' ' . $this->jam() . ') · kuota ' . $this->terisi . '/' . $this->kuota
            . ($this->isFull() ? ' · PENUH' : '');
    }

    /** Label untuk mahasiswa: tanpa angka kuota, hanya penanda penuh. */
    public function labelMahasiswa(): string
    {
        return $this->label() . ' (' . $this->hari . ' ' . $this->jam() . ')' . ($this->isFull() ? ' · Penuh' : '');
    }

    /** Apakah jadwal bertabrakan dengan kelas lain (hari sama & jam beririsan). */
    public function bentrokDengan(Kelas $lain): bool
    {
        if ($this->id === $lain->id || $this->hari !== $lain->hari) {
            return false;
        }
        return $this->jam_mulai < $lain->jam_selesai && $lain->jam_mulai < $this->jam_selesai;
    }
}
