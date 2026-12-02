<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tambahan untuk pemodelan TO-BE: otomatisasi lane Siakad, kriteria tertulis, templat penolakan, pengingat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kriteria_pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('template_penolakan', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('alasan');
            $table->text('alternatif');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('rekap_pengaduan', function (Blueprint $table) {
            $table->boolean('otomatis')->default(false);                    // S03: direkap otomatis oleh Siakad
            $table->unsignedBigInteger('kelas_id')->nullable()->index();    // rekap per kelas
            $table->dateTime('batas_keputusan_at')->nullable();             // S04: batas waktu keputusan Koorprodi
        });

        Schema::table('keputusan_pengaduan', function (Blueprint $table) {
            $table->json('kriteria_hasil')->nullable();                     // S05
            $table->unsignedBigInteger('template_penolakan_id')->nullable(); // S06
            $table->text('alternatif_penolakan')->nullable();               // S06
            $table->dateTime('notifikasi_dikirim_at')->nullable();          // S07 / S09
        });

        Schema::table('masa_kprs', function (Blueprint $table) {
            $table->unsignedTinyInteger('pengingat_hari')->default(2);      // S17
            $table->dateTime('pengingat_dikirim_at')->nullable();           // S18
        });

        Schema::table('kprs_pengajuan', function (Blueprint $table) {
            $table->dateTime('kuota_dicek_at')->nullable();                 // S01
            $table->dateTime('pengingat_dikirim_at')->nullable();           // S18
            $table->dateTime('pengingat_ditindaklanjuti_at')->nullable();   // S21 / S23
        });

        Schema::table('pengaduan', function (Blueprint $table) {
            $table->boolean('terintegrasi')->default(false);                // S02: form baku Siakad
        });

        $now = now();
        DB::table('kriteria_pengaduan')->insert([
            ['nama' => 'Kendala terbukti pada data Siakad', 'keterangan' => 'Kelas benar-benar penuh atau jadwal memang bentrok.', 'urutan' => 1, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Jumlah pengaduan memadai', 'keterangan' => 'Jumlah mahasiswa terdampak cukup untuk menambah kuota / membuka kelas.', 'urutan' => 2, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Dosen pengampu & ruang tersedia', 'keterangan' => 'Ada dosen dan ruang pada jadwal yang diusulkan.', 'urutan' => 3, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Tidak melampaui kapasitas', 'keterangan' => 'Penambahan kuota tidak melebihi kapasitas ruang / beban dosen.', 'urutan' => 4, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('template_penolakan')->insert([
            ['judul' => 'Jumlah pengaduan belum memenuhi', 'alasan' => 'Jumlah pengaduan untuk kelas ini belum memenuhi batas minimum pembukaan kelas / penambahan kuota.', 'alternatif' => 'Pilih kelas paralel lain yang masih tersedia, atau ambil mata kuliah ini pada semester berikutnya.', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['judul' => 'Dosen / ruang tidak tersedia', 'alasan' => 'Dosen pengampu atau ruang belum tersedia pada jadwal yang diusulkan.', 'alternatif' => 'Ambil kelas lain yang tersedia dan konsultasikan dengan Dosen Wali.', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['judul' => 'Kendala tidak terbukti', 'alasan' => 'Data Siakad menunjukkan kelas masih memiliki kuota atau jadwal tidak bentrok.', 'alternatif' => 'Lakukan perubahan KPRS langsung di Siakad pada kelas yang masih tersedia.', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Aktor sistem untuk lane Siakad (tidak dipakai login: kata sandi acak)
        if (! DB::table('users')->where('email', 'siakad@kprs.test')->exists()) {
            DB::table('users')->insert([
                'name' => 'Siakad (Sistem Otomatis)', 'email' => 'siakad@kprs.test',
                'password' => Hash::make(Str::random(40)), 'role' => 'siakad', 'nim_nip' => 'SYS-001',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pengaduan', fn (Blueprint $t) => $t->dropColumn('terintegrasi'));
        Schema::table('kprs_pengajuan', fn (Blueprint $t) => $t->dropColumn(['kuota_dicek_at', 'pengingat_dikirim_at', 'pengingat_ditindaklanjuti_at']));
        Schema::table('masa_kprs', fn (Blueprint $t) => $t->dropColumn(['pengingat_hari', 'pengingat_dikirim_at']));
        Schema::table('keputusan_pengaduan', fn (Blueprint $t) => $t->dropColumn(['kriteria_hasil', 'template_penolakan_id', 'alternatif_penolakan', 'notifikasi_dikirim_at']));
        Schema::table('rekap_pengaduan', fn (Blueprint $t) => $t->dropColumn(['otomatis', 'kelas_id', 'batas_keputusan_at']));
        Schema::dropIfExists('template_penolakan');
        Schema::dropIfExists('kriteria_pengaduan');
        DB::table('users')->where('email', 'siakad@kprs.test')->delete();
    }
};
