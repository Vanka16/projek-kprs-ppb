<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeputusanPengaduan extends Model
{
    protected $table = 'keputusan_pengaduan';

    protected $guarded = [];

    protected $casts = [
        'rekomendasi' => 'array',
        'pengaturan' => 'array',
        'kriteria_hasil' => 'array',
        'notifikasi_dikirim_at' => 'datetime',
        'analisis_at' => 'datetime',
        'keputusan_at' => 'datetime',
        'catatan_penolakan_at' => 'datetime',
        'rekomendasi_at' => 'datetime',
        'instruksi_diteruskan_at' => 'datetime',
        'instruksi_diterima_at' => 'datetime',
        'pengaturan_at' => 'datetime',
        'database_diupdate_at' => 'datetime',
        'konfirmasi_dikirim_at' => 'datetime',
        'himatif_menerima_at' => 'datetime',
        'pengumuman_diteruskan_at' => 'datetime',
    ];

    public function rekap(): BelongsTo
    {
        return $this->belongsTo(RekapPengaduan::class, 'rekap_pengaduan_id');
    }

    public function koorprodi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koorprodi_id');
    }

    public function kasus()
    {
        return $this->rekap->kasus();
    }
}
