<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KRS/KPRS di Siakad (diubah mahasiswa pada T5 / T24 / divalidasi pada T35)
        Schema::create('rencana_studi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('masa_kprs_id')->constrained('masa_kprs')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('sumber', 10)->default('KRS'); // KRS | T5 | T24
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'masa_kprs_id', 'kelas_id']);
        });

        // Daftar presensi sivitas: TIDAK otomatis ikut Siakad (pain point PP7), disinkron manual di T27
        Schema::create('presensi_sivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('masa_kprs_id')->constrained('masa_kprs')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('disinkron_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'masa_kprs_id', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_sivitas');
        Schema::dropIfExists('rencana_studi');
    }
};
