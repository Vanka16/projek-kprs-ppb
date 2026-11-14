<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SusulanKprs extends Model
{
    protected $table = 'susulan_kprs';

    protected $guarded = [];

    protected $casts = [
        'diajukan_at' => 'datetime',
        'dinilai_at' => 'datetime',
        'akses_dibuka_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(KprsPengajuan::class, 'kprs_pengajuan_id');
    }

    public function masa(): BelongsTo
    {
        return $this->belongsTo(MasaKprs::class, 'masa_kprs_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }
}
