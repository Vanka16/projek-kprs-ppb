<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peran (lane BPMN): mahasiswa, dosen_wali, himatif, koorprodi, admin_akademik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('mahasiswa')->index();
            $table->string('nim_nip', 30)->nullable()->unique();
            $table->string('angkatan', 4)->nullable();
            $table->unsignedBigInteger('dosen_wali_id')->nullable()->index(); // khusus mahasiswa
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'nim_nip', 'angkatan', 'dosen_wali_id']);
        });
    }
};
