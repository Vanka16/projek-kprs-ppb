<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiSivitas extends Model
{
    protected $table = 'presensi_sivitas';

    protected $fillable = ['mahasiswa_id', 'masa_kprs_id', 'kelas_id', 'disinkron_oleh'];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
}
