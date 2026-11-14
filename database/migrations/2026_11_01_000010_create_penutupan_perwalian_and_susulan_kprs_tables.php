<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // T32, G5, E6 per (masa KPRS, Dosen Wali)
        Schema::create('penutupan_perwalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masa_kprs_id')->constrained('masa_kprs')->cascadeOnDelete();
            $table->foreignId('dosen_wali_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('informasi_diterima_at');            // T32
            $table->boolean('semua_tervalidasi');                 // G5 (Ya / Tidak)
            $table->dateTime('perwalian_selesai_at')->nullable(); // E6
            $table->dateTime('susulan_diajukan_at')->nullable();  // T33
            $table->timestamps();
            $table->unique(['masa_kprs_id', 'dosen_wali_id']);
        });

        // T33 -> T34 -> G6 -> (E7 | T35 -> E8)
        Schema::create('susulan_kprs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kprs_pengajuan_id')->constrained('kprs_pengajuan')->cascadeOnDelete();
            $table->foreignId('masa_kprs_id')->constrained('masa_kprs')->cascadeOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('users')->cascadeOnDelete(); // Dosen Wali
            $table->text('alasan');                                // T33
            $table->dateTime('diajukan_at');
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete(); // Koorprodi
            $table->text('catatan_penilaian')->nullable();         // T34
            $table->string('keputusan', 10)->nullable();           // G6: disetujui | ditolak
            $table->dateTime('dinilai_at')->nullable();
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete(); // Admin
            $table->dateTime('akses_dibuka_at')->nullable();       // T35
            $table->string('status', 12)->default('diajukan');     // diajukan | disetujui | ditolak | selesai
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('susulan_kprs');
        Schema::dropIfExists('penutupan_perwalian');
    }
};
