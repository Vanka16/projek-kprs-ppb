<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris = satu instans proses BPMN (dimulai di E1).
 * posisi = kode elemen BPMN (T1..T35 / G1..G6) yang sedang menunggu dikerjakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kprs_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_wali_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('masa_kprs_id')->constrained('masa_kprs')->cascadeOnDelete();

            // E1
            $table->string('jenis_kendala', 20);                 // bentrok | kelas_penuh
            $table->foreignId('kelas_tujuan_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('mk_bentrok')->nullable();
            $table->text('keterangan')->nullable();

            // posisi & status proses
            $table->string('posisi', 10)->index();
            $table->string('status', 20)->default('berjalan')->index(); // berjalan | terhenti | selesai
            $table->string('akhir_kode', 5)->nullable();                // E3 | E7 | E8 | T20 (tanpa end event)
            $table->boolean('kelas_penuh')->nullable();                 // jawaban G1
            $table->foreignId('kelas_dipilih_id')->nullable()->constrained('kelas')->nullOnDelete(); // hasil T5 / T24

            // T25-T27 (presensi sivitas)
            $table->dateTime('laporan_presensi_at')->nullable();        // T26
            $table->text('catatan_laporan')->nullable();
            $table->dateTime('presensi_disinkron_at')->nullable();      // T27

            // T28-T30 (+ T35)
            $table->string('validasi_status', 25)->default('belum');    // belum | tervalidasi | tervalidasi_susulan | tidak_tervalidasi
            $table->dateTime('diajukan_validasi_at')->nullable();       // T28
            $table->dateTime('divalidasi_at')->nullable();              // T29 / T35
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('selesai_at')->nullable();
            $table->timestamps();
        });

        // T1-T4 Perwalian
        Schema::create('perwalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kprs_pengajuan_id')->constrained('kprs_pengajuan')->cascadeOnDelete();
            $table->foreignId('dosen_wali_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('mode', 10);                  // offline | online  (T1)
            $table->text('uraian');                      // T1
            $table->dateTime('diajukan_at');             // T1
            $table->text('catatan_tinjauan')->nullable();// T2
            $table->dateTime('ditinjau_at')->nullable(); // T2
            $table->text('arahan')->nullable();          // T3
            $table->dateTime('arahan_dikirim_at')->nullable();   // T3
            $table->dateTime('arahan_diterima_at')->nullable();  // T4
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perwalian');
        Schema::dropIfExists('kprs_pengajuan');
    }
};
