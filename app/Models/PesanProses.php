<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanProses extends Model
{
    protected $table = 'pesan_proses';

    protected $guarded = [];

    protected $casts = ['dibaca_at' => 'datetime'];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(KprsPengajuan::class, 'kprs_pengajuan_id');
    }
}
