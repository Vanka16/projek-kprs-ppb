<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengaduan extends Model
{
    protected $table = 'pengaduan';

    protected $guarded = [];

    protected $casts = [
        'diajukan_at' => 'datetime',
        'diterima_himatif_at' => 'datetime',
        'form_dibagikan_at' => 'datetime',
        'form_diisi_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(KprsPengajuan::class, 'kprs_pengajuan_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function rekap(): BelongsTo
    {
        return $this->belongsTo(RekapPengaduan::class, 'rekap_pengaduan_id');
    }
}
