<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data object "File Rekapitulasi Pengaduan" (T9 -> T10 -> T11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('dibuat_oleh')->constrained('users')->cascadeOnDelete(); // HIMATIF
            $table->text('catatan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status', 15)->default('disusun'); // disusun (T9) | diserahkan (T10) | diterima (T11)
            $table->dateTime('disusun_at');                   // T9
            $table->dateTime('diserahkan_at')->nullable();    // T10
            $table->dateTime('diterima_at')->nullable();      // T11
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_pengaduan');
    }
};
