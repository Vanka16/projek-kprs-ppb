<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perwalian extends Model
{
    protected $table = 'perwalian';

    protected $guarded = [];

    protected $casts = [
        'diajukan_at' => 'datetime',
        'ditinjau_at' => 'datetime',
        'arahan_dikirim_at' => 'datetime',
        'arahan_diterima_at' => 'datetime',
    ];
}
