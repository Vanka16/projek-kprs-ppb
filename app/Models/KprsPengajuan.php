<?php

namespace App\Models;

use App\Support\Bpmn;
use App\Support\Langkah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KprsPengajuan extends Model
{
    protected $table = 'kprs_pengajuan';

    protected $guarded = [];

    protected $casts = [
        'kelas_penuh' => 'boolean',
        'laporan_presensi_at' => 'datetime',
        'presensi_disinkron_at' => 'datetime',
        'diajukan_validasi_at' => 'datetime',
        'divalidasi_at' => 'datetime',
        'selesai_at' => 'datetime',
        'kuota_dicek_at' => 'datetime',
        'pengingat_dikirim_at' => 'datetime',
        'pengingat_ditindaklanjuti_at' => 'datetime',
    ];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_wali_id');
    }

    public function masa(): BelongsTo
    {
        return $this->belongsTo(MasaKprs::class, 'masa_kprs_id');
    }

    public function kelasTujuan(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_tujuan_id');
    }

    public function kelasDipilih(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_dipilih_id');
    }

    public function perwalian(): HasOne
    {
        return $this->hasOne(Perwalian::class, 'kprs_pengajuan_id');
    }

    public function pengaduan(): HasOne
    {
        return $this->hasOne(Pengaduan::class, 'kprs_pengajuan_id');
    }

    public function susulan(): HasOne
    {
        return $this->hasOne(SusulanKprs::class, 'kprs_pengajuan_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProsesLog::class, 'kprs_pengajuan_id');
    }

    public function posisiNama(): string
    {
        if ($this->status === 'berjalan') {
            return 'Menunggu: ' . Langkah::judul($this->posisi) . ' (' . Bpmn::roleLabel(Bpmn::element($this->posisi)['lane']) . ')';
        }
        if ($this->status === 'terhenti') {
            return 'Berhenti — pengaduan ditolak';
        }

        return 'Selesai — ' . Langkah::judul((string) $this->akhir_kode);
    }

    /** Laporan presensi (T26) yang menunggu sinkronisasi Admin (T27). */
    public function laporanPresensiMenunggu(): bool
    {
        return $this->laporan_presensi_at !== null && $this->presensi_disinkron_at === null;
    }
}
