<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kriteria tertulis penilaian kelayakan pengaduan (S05). */
class KriteriaPengaduan extends Model
{
    protected $table = 'kriteria_pengaduan';
    protected $fillable = ['nama', 'keterangan', 'urutan', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];

    public static function aktifUrut()
    {
        return static::where('aktif', true)->orderBy('urutan')->get();
    }
}
