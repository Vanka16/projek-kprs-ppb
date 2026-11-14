<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data kelas di Siakad (kuota dipakai gateway G1; diubah di T17/T18). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('nama_kelas', 10);
            $table->string('hari', 10);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruang', 30)->nullable();
            $table->unsignedInteger('kuota')->default(40);
            $table->unsignedInteger('terisi')->default(0);
            $table->string('jenis', 10)->default('reguler'); // reguler | baru (dibuka lewat T18)
            $table->unsignedBigInteger('keputusan_pengaduan_id')->nullable(); // asal kelas baru
            $table->timestamps();
            $table->unique(['mata_kuliah_id', 'nama_kelas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
