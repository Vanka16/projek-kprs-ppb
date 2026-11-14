<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jejak eksekusi setiap elemen BPMN (E/T/G) -> dipakai untuk timeline & peta proses
        Schema::create('proses_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kprs_pengajuan_id')->nullable()->constrained('kprs_pengajuan')->cascadeOnDelete();
            $table->foreignId('masa_kprs_id')->nullable()->constrained('masa_kprs')->cascadeOnDelete();
            $table->string('kode', 5)->index();      // E1, T1, G1 ...
            $table->string('nama');
            $table->string('tipe', 10);              // start | task | gateway | end
            $table->string('lane', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cabang')->nullable();    // label cabang gateway (Ya / Tidak / Di terima / Di tolak ...)
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Message flow (garis biru putus-putus antarpool)
        Schema::create('pesan_proses', function (Blueprint $table) {
            $table->id();
            $table->string('dari_kode', 5);
            $table->string('ke_kode', 5);
            $table->string('dari_role', 30);
            $table->string('ke_role', 30)->index();
            $table->foreignId('ke_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('kprs_pengajuan_id')->nullable()->constrained('kprs_pengajuan')->cascadeOnDelete();
            $table->foreignId('masa_kprs_id')->nullable()->constrained('masa_kprs')->cascadeOnDelete();
            $table->foreignId('rekap_pengaduan_id')->nullable()->constrained('rekap_pengaduan')->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi')->nullable();
            $table->dateTime('dibaca_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_proses');
        Schema::dropIfExists('proses_log');
    }
};
