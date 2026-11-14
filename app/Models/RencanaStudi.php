<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RencanaStudi extends Model
{
    protected $table = 'rencana_studi';

    protected $fillable = ['mahasiswa_id', 'masa_kprs_id', 'kelas_id', 'sumber'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}
