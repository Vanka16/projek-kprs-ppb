<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProsesLog extends Model
{
    protected $table = 'proses_log';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(KprsPengajuan::class, 'kprs_pengajuan_id');
    }
}
