<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenWaliController;
use App\Http\Controllers\HimatifController;
use App\Http\Controllers\KoorprodiController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PesanController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SiakadController;
use App\Http\Controllers\SusulanController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute dikelompokkan per peran
|--------------------------------------------------------------------------
*/

$role = fn (string ...$roles) => RoleMiddleware::class . ':' . implode(',', $roles);

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () use ($role) {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Umum (semua lane)
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('siakad/kelas', [SiakadController::class, 'kelas'])
        ->middleware($role('mahasiswa', 'himatif', 'koorprodi', 'dosen_wali', 'admin_akademik'))->name('siakad.kelas'); // S01 mahasiswa cek kuota & jadwal
    Route::get('pesan', [PesanController::class, 'index'])->name('pesan.index');
    Route::get('pesan/{pesan}', [PesanController::class, 'baca'])->name('pesan.baca');
    Route::get('pengajuan/{pengajuan}', [PengajuanController::class, 'show'])->name('pengajuan.show');

    // File Rekapitulasi Pengaduan + keputusan (HIMATIF, Koorprodi, Admin)
    Route::middleware($role('himatif', 'koorprodi', 'admin_akademik'))->group(function () {
        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/{rekap}', [RekapController::class, 'show'])->name('rekap.show');
        Route::get('rekap/{rekap}/unduh', [RekapController::class, 'unduh'])->name('rekap.unduh');
    });

    // KPRS susulan / dispensasi (Dosen Wali T33, Koorprodi T34, Admin T35)
    Route::get('susulan', [SusulanController::class, 'index'])
        ->middleware($role('dosen_wali', 'koorprodi', 'admin_akademik'))->name('susulan.index');

    // ---------------- Lane MAHASISWA ----------------
    Route::middleware($role('mahasiswa'))->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('pengajuan', [MahasiswaController::class, 'index'])->name('pengajuan.index');
        Route::get('pengajuan/baru', [MahasiswaController::class, 'create'])->name('pengajuan.create');
        Route::post('pengajuan', [MahasiswaController::class, 'store'])->name('pengajuan.store');          // E1
        Route::post('pengajuan/{pengajuan}/{langkah}', [MahasiswaController::class, 'langkah'])->name('langkah');
        Route::get('krs', [MahasiswaController::class, 'krs'])->name('krs');
    });

    // ---------------- Lane DOSEN WALI ----------------
    Route::middleware($role('dosen_wali'))->prefix('dosen-wali')->name('dosenwali.')->group(function () {
        Route::get('bimbingan', [DosenWaliController::class, 'bimbingan'])->name('bimbingan');
        Route::post('pengajuan/{pengajuan}/{langkah}', [DosenWaliController::class, 'langkah'])->name('langkah');   // T2, T3, T29
        Route::get('tertunda', [DosenWaliController::class, 'tertunda'])->name('tertunda');                                   // S22
        Route::get('penutupan', [DosenWaliController::class, 'penutupan'])->name('penutupan');
        Route::post('penutupan/{masa}/{langkah}', [DosenWaliController::class, 'langkahPenutupan'])->name('penutupan.langkah'); // T32, T33
    });

    // ---------------- Lane HIMATIF ----------------
    Route::middleware($role('himatif'))->prefix('himatif')->name('himatif.')->group(function () {
        Route::get('pengaduan', [HimatifController::class, 'pengaduan'])->name('pengaduan');
        Route::post('pengajuan/{pengajuan}/{langkah}', [HimatifController::class, 'langkahKasus'])->name('langkah');      // T7
        Route::get('pengumuman', [HimatifController::class, 'pengumuman'])->name('pengumuman');                           // S12 (opsional)
        Route::post('pengumuman/{keputusan}', [HimatifController::class, 'pengumumanStore'])->name('pengumuman.store');
        Route::post('rekap', [HimatifController::class, 'rekapStore'])->name('rekap.store');                              // T9
        Route::post('rekap/{rekap}/t10', [HimatifController::class, 'rekapT10'])->name('rekap.t10');                      // T10
        Route::post('keputusan/{keputusan}/{langkah}', [HimatifController::class, 'langkahKeputusan'])->name('keputusan'); // T20, T21, T22
    });

    // ---------------- Lane KOORPRODI ----------------
    Route::middleware($role('koorprodi'))->prefix('koorprodi')->name('koorprodi.')->group(function () {
        Route::post('rekap/{rekap}/t11', [KoorprodiController::class, 'rekapT11'])->name('rekap.t11');                      // T11
        Route::post('keputusan/{keputusan}/{langkah}', [KoorprodiController::class, 'langkahKeputusan'])->name('keputusan'); // T12, G2, T13, T14, T15
        Route::post('susulan/{susulan}/t34', [KoorprodiController::class, 'susulanT34'])->name('susulan.t34');             // T34, G6, E7
    });

    // ---------------- Lane ADMIN AKADEMIK & SISTEM ----------------
    Route::middleware($role('admin_akademik'))->prefix('admin')->name('admin.')->group(function () {
        Route::get('masa', [AdminController::class, 'masaIndex'])->name('masa.index');
        Route::post('masa', [AdminController::class, 'masaStore'])->name('masa.store');
        Route::post('masa/{masa}/{langkah}', [AdminController::class, 'masaLangkah'])->name('masa.langkah');               // E4, T31 (E5)
        Route::post('keputusan/{keputusan}/{langkah}', [AdminController::class, 'langkahKeputusan'])->name('keputusan');   // T16–T19
        Route::get('presensi', [AdminController::class, 'presensiIndex'])->name('presensi.index');
        Route::post('presensi/{pengajuan}/t27', [AdminController::class, 'presensiT27'])->name('presensi.t27');            // T27 (E2)
        Route::post('susulan/{susulan}/t35', [AdminController::class, 'susulanT35'])->name('susulan.t35');                 // T35 (E8)
    });
});
