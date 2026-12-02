<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Templat penolakan berisi alasan & alternatif untuk mahasiswa (S06). */
class TemplatePenolakan extends Model
{
    protected $table = 'template_penolakan';
    protected $fillable = ['judul', 'alasan', 'alternatif', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];
}
