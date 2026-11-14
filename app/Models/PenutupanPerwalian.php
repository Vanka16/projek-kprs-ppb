<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenutupanPerwalian extends Model
{
    protected $table = 'penutupan_perwalian';

    protected $guarded = [];

    protected $casts = [
        'semua_tervalidasi' => 'boolean',
        'informasi_diterima_at' => 'datetime',
        'perwalian_selesai_at' => 'datetime',
        'susulan_diajukan_at' => 'datetime',
    ];
}
