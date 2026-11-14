<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T11..T22: keputusan Koorprodi atas satu rekapitulasi, instruksi ke Admin, pengaturan di Siakad,
 * konfirmasi, sampai pengumuman HIMATIF. posisi = elemen BPMN yang sedang menunggu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keputusan_pengaduan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekap_pengaduan_id')->unique()->constrained('rekap_pengaduan')->cascadeOnDelete();
            $table->foreignId('koorprodi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('posisi', 10)->index();
            $table->string('status', 15)->default('berjalan'); // berjalan | selesai | terhenti

            $table->text('analisis')->nullable();                 // T12
            $table->dateTime('analisis_at')->nullable();
            $table->string('keputusan', 10)->nullable();          // G2: diterima | ditolak
            $table->dateTime('keputusan_at')->nullable();

            $table->text('catatan_penolakan')->nullable();        // T13
            $table->dateTime('catatan_penolakan_at')->nullable();

            $table->json('rekomendasi')->nullable();             // T14 (per kelas)
            $table->dateTime('rekomendasi_at')->nullable();
            $table->dateTime('instruksi_diteruskan_at')->nullable(); // T15

            $table->dateTime('instruksi_diterima_at')->nullable();   // T16
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('pengaturan')->nullable();              // T17
            $table->dateTime('pengaturan_at')->nullable();
            $table->dateTime('database_diupdate_at')->nullable();    // T18
            $table->dateTime('konfirmasi_dikirim_at')->nullable();   // T19

            $table->dateTime('himatif_menerima_at')->nullable();     // T20 / T21
            $table->text('pengumuman')->nullable();                  // T22
            $table->dateTime('pengumuman_diteruskan_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keputusan_pengaduan');
    }
};
