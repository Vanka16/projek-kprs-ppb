<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RekapPengaduan extends Model
{
    protected $table = 'rekap_pengaduan';

    protected $guarded = [];

    protected $casts = [
        'disusun_at' => 'datetime',
        'diserahkan_at' => 'datetime',
        'diterima_at' => 'datetime',
        'batas_keputusan_at' => 'datetime',
        'otomatis' => 'boolean',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'rekap_pengaduan_id');
    }

    public function keputusan(): HasOne
    {
        return $this->hasOne(KeputusanPengaduan::class, 'rekap_pengaduan_id');
    }

    /** Seluruh kasus KPRS yang tergabung dalam rekapitulasi ini. */
    public function kasus()
    {
        return KprsPengajuan::whereIn('id', $this->pengaduan()->pluck('kprs_pengajuan_id'))->get();
    }

    /** Posisi proses (kode langkah internal) yang sedang menunggu. */
    public function posisi(): string
    {
        if ($this->keputusan) {
            return $this->keputusan->posisi;
        }
        return match ($this->status) {
            'disusun' => 'T10',
            'diserahkan' => 'T11',
            default => 'T12',
        };
    }
}
