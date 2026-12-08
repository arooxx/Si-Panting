<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\BalitaController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\GrafikController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/beranda');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'tampilkan'])->name('login');
    Route::post('/masuk', [LoginController::class, 'masuk'])->name('login.proses');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'keluar'])->name('logout');

    // Laporan bulanan: hanya kader dan bidan (memuat data pribadi anak dan wali).
    Route::middleware(EnsureRole::class . ':kader,bidan')->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/unduh/{jenis}', [LaporanController::class, 'unduh'])->name('unduh');
    });

    // Jadwal Posyandu: semua peran boleh melihat, hanya kader yang mengelola.
    Route::middleware(EnsureRole::class . ':kader')->prefix('jadwal')->name('jadwal.')->group(function () {
        Route::get('/buat', [JadwalController::class, 'create'])->name('create');
        Route::post('/', [JadwalController::class, 'store'])->name('store');
        Route::get('/{jadwal}/ubah', [JadwalController::class, 'edit'])->whereNumber('jadwal')->name('edit');
        Route::put('/{jadwal}', [JadwalController::class, 'update'])->whereNumber('jadwal')->name('update');
        Route::delete('/{jadwal}', [JadwalController::class, 'destroy'])->whereNumber('jadwal')->name('destroy');
    });
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');

    Route::get('/akun-saya', [PasswordController::class, 'tampilkan'])->name('akun.password');
    Route::post('/akun-saya', [PasswordController::class, 'perbarui'])->name('akun.password.perbarui');

    Route::get('/beranda', function () {
        return redirect()->route(match (auth()->user()->role) {
            'kader' => 'kader.beranda',
            'bidan' => 'bidan.beranda',
            default => 'ibu.beranda',
        });
    })->name('beranda');

    Route::middleware(EnsureRole::class . ':ibu')->prefix('ibu')->name('ibu.')->group(function () {
        Route::get('/', [BerandaController::class, 'ibu'])->name('beranda');
        Route::get('/anak/{child}/grafik', [GrafikController::class, 'ibu'])->whereNumber('child')->name('grafik');
    });

    Route::middleware(EnsureRole::class . ':kader')->prefix('kader')->name('kader.')->group(function () {
        Route::get('/', [BerandaController::class, 'kader'])->name('beranda');

        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::get('/akun/buat', [AkunController::class, 'create'])->name('akun.create');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::post('/akun/{user}/reset', [AkunController::class, 'reset'])->name('akun.reset');
        Route::post('/akun/{user}/status', [AkunController::class, 'status'])->name('akun.status');
    });

    Route::middleware(EnsureRole::class . ':bidan')->prefix('bidan')->name('bidan.')->group(function () {
        Route::get('/', [BerandaController::class, 'bidan'])->name('beranda');
    });

    // Data balita. Rute kader didaftarkan lebih dulu agar /buat tidak terbaca sebagai {child}.
    Route::middleware(EnsureRole::class . ':kader')->prefix('balita')->name('balita.')->group(function () {
        Route::get('/buat', [BalitaController::class, 'create'])->name('create');
        Route::post('/', [BalitaController::class, 'store'])->name('store');
        Route::get('/{child}/ubah', [BalitaController::class, 'edit'])->whereNumber('child')->name('edit');
        Route::put('/{child}', [BalitaController::class, 'update'])->whereNumber('child')->name('update');

        Route::get('/{child}/periksa', [PemeriksaanController::class, 'create'])->whereNumber('child')->name('periksa.create');
        Route::post('/{child}/periksa', [PemeriksaanController::class, 'store'])->whereNumber('child')->name('periksa.store');
        Route::get('/{child}/periksa/{pemeriksaan}/koreksi', [PemeriksaanController::class, 'edit'])
            ->whereNumber(['child', 'pemeriksaan'])->name('periksa.edit');
        Route::put('/{child}/periksa/{pemeriksaan}', [PemeriksaanController::class, 'update'])
            ->whereNumber(['child', 'pemeriksaan'])->name('periksa.update');
    });

    // Catatan dan edukasi: hanya bidan yang menulis.
    Route::middleware(EnsureRole::class . ':bidan')->prefix('balita')->name('balita.')->group(function () {
        Route::post('/{child}/catatan', [CatatanController::class, 'store'])->whereNumber('child')->name('catatan.store');
        Route::get('/{child}/catatan/{catatan}/ubah', [CatatanController::class, 'edit'])
            ->whereNumber(['child', 'catatan'])->name('catatan.edit');
        Route::put('/{child}/catatan/{catatan}', [CatatanController::class, 'update'])
            ->whereNumber(['child', 'catatan'])->name('catatan.update');
        Route::delete('/{child}/catatan/{catatan}', [CatatanController::class, 'destroy'])
            ->whereNumber(['child', 'catatan'])->name('catatan.destroy');
        Route::post('/{child}/catatan/{catatan}/sembunyi', [CatatanController::class, 'sembunyi'])
            ->whereNumber(['child', 'catatan'])->name('catatan.sembunyi');
    });

    Route::middleware(EnsureRole::class . ':kader,bidan')->prefix('balita')->name('balita.')->group(function () {
        Route::get('/', [BalitaController::class, 'index'])->name('index');
        Route::get('/{child}', [BalitaController::class, 'show'])->whereNumber('child')->name('show');
        Route::get('/{child}/grafik', [GrafikController::class, 'nakes'])->whereNumber('child')->name('grafik');
        Route::get('/{child}/periksa/{pemeriksaan}', [PemeriksaanController::class, 'show'])
            ->whereNumber(['child', 'pemeriksaan'])->name('periksa.show');
    });
});
