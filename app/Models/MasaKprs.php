<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasaKprs extends Model
{
    protected $table = 'masa_kprs';

    protected $fillable = [
        'nama', 'tahun_ajaran', 'semester', 'tanggal_mulai', 'tanggal_selesai',
        'status', 'batas_waktu_tercapai_at', 'ditutup_at', 'ditutup_oleh',
        'pengingat_hari', 'pengingat_dikirim_at',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'batas_waktu_tercapai_at' => 'datetime',
        'ditutup_at' => 'datetime',
        'pengingat_dikirim_at' => 'datetime',
    ];

    public function pengajuan(): HasMany
    {
        return $this->hasMany(KprsPengajuan::class, 'masa_kprs_id');
    }

    public function isDitutup(): bool
    {
        return $this->status === 'ditutup';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'buka' => 'Masa KPRS dibuka',
            'batas_tercapai' => 'Batas waktu tercapai',
            'ditutup' => 'Masa KPRS ditutup',
            default => $this->status,
        };
    }

    /** Masa yang masih menerima input KPRS (belum ditutup T31). */
    public static function aktif(): ?self
    {
        return static::where('status', '!=', 'ditutup')->latest('tanggal_mulai')->first();
    }
}
