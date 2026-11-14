<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Masa KPRS. status: buka -> batas_tercapai (E4) -> ditutup (T31, E5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('masa_kprs', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('tahun_ajaran', 9);
            $table->string('semester', 10); // ganjil | genap
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai'); // batas waktu (pemicu E4)
            $table->string('status', 20)->default('buka')->index();
            $table->dateTime('batas_waktu_tercapai_at')->nullable(); // E4
            $table->dateTime('ditutup_at')->nullable();              // T31 / E5
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('masa_kprs');
    }
};
