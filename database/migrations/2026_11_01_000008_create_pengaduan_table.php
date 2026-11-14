<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** T6 (pengaduan awal) -> T7 (HIMATIF bagikan form) -> T8 (form diisi) -> T9 (direkap). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kprs_pengajuan_id')->constrained('kprs_pengajuan')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();

            // T6 - pengaduan awal (saluran tidak baku, PP2)
            $table->string('saluran', 100);
            $table->text('isi_pengaduan_awal');
            $table->dateTime('diajukan_at');

            // T7 - HIMATIF menerima & membagikan form
            $table->dateTime('diterima_himatif_at')->nullable();
            $table->dateTime('form_dibagikan_at')->nullable();
            $table->foreignId('form_dibagikan_oleh')->nullable()->constrained('users')->nullOnDelete();

            // T8 - isian form pengaduan kendala
            $table->string('nim', 30)->nullable();
            $table->string('kode_mk', 20)->nullable();
            $table->string('nama_kelas', 10)->nullable();
            $table->string('jenis_kendala', 20)->nullable();
            $table->string('mk_bentrok')->nullable();
            $table->text('alasan')->nullable();
            $table->dateTime('form_diisi_at')->nullable();

            // T9 - masuk rekapitulasi
            $table->foreignId('rekap_pengaduan_id')->nullable()->constrained('rekap_pengaduan')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan');
    }
};
