<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Staff\BerandaController;
use App\Http\Controllers\Staff\RekapController;
use App\Http\Controllers\Staff\RiwayatController;
use App\Http\Controllers\Staff\SantriController;
use App\Http\Controllers\Staff\StatusPembayaranController;
use App\Http\Controllers\Staff\TarifController;
use App\Http\Controllers\Staff\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return $user === null
        ? redirect()->route('login')
        : redirect()->route($user->berandaRoute());
})->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'tampilkan'])->name('login');
    Route::post('/login', [LoginController::class, 'masuk'])->middleware('throttle:login');
});

Route::post('/logout', [LoginController::class, 'keluar'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dokumen/{dokumen}', DokumenController::class)
    ->middleware('auth')
    ->name('dokumen.unduh');

/*
|--------------------------------------------------------------------------
| Area Bendahara
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:bendahara'])
    ->prefix('bendahara')
    ->name('bendahara.')
    ->group(function () {
        Route::get('/', BerandaController::class)->name('beranda');

        Route::get('tarif', [TarifController::class, 'index'])->name('tarif.index');
        Route::post('tarif', [TarifController::class, 'store'])->name('tarif.store');
        Route::post('tarif/terbitkan', [TarifController::class, 'terbitkan'])->name('tarif.terbitkan');

        Route::get('santri', [SantriController::class, 'index'])->name('santri.index');
        Route::get('santri/tambah', [SantriController::class, 'create'])->name('santri.create');
        Route::post('santri', [SantriController::class, 'store'])->name('santri.store');
        Route::get('santri/{santri}', [SantriController::class, 'show'])->name('santri.show');
        Route::get('santri/{santri}/ubah', [SantriController::class, 'edit'])->name('santri.edit');
        Route::put('santri/{santri}', [SantriController::class, 'update'])->name('santri.update');
        Route::post('santri/{santri}/status', [SantriController::class, 'toggle'])->name('santri.toggle');
        Route::post('santri/{santri}/akun/{user}/status', [SantriController::class, 'toggleAkun'])->name('santri.akun.toggle');

        Route::get('status', [StatusPembayaranController::class, 'index'])->name('status.index');
        Route::get('status/{santri}/catat', [StatusPembayaranController::class, 'catat'])->name('status.catat');
        Route::post('status/{santri}/catat', [StatusPembayaranController::class, 'store'])->name('status.store');

        Route::get('transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
        Route::post('transaksi/{transaksi}/batal', [TransaksiController::class, 'batal'])->name('transaksi.batal');
        Route::post('transaksi/{transaksi}/dokumen', [TransaksiController::class, 'unggah'])->name('transaksi.dokumen');

        Route::get('riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/ekspor', [RekapController::class, 'export'])->name('rekap.export');
    });

/*
|--------------------------------------------------------------------------
| Area Pimpinan (baca-saja, tidak ada route mutasi/ekspor)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pimpinan'])
    ->prefix('pimpinan')
    ->name('pimpinan.')
    ->group(function () {
        Route::get('/', BerandaController::class)->name('beranda');

        Route::get('tarif', [TarifController::class, 'index'])->name('tarif.index');

        Route::get('santri', [SantriController::class, 'index'])->name('santri.index');
        Route::get('santri/{santri}', [SantriController::class, 'show'])->name('santri.show');

        Route::get('status', [StatusPembayaranController::class, 'index'])->name('status.index');

        Route::get('transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');

        Route::get('riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
    });

/*
|--------------------------------------------------------------------------
| Portal Santri / Wali
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:santri_wali'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('tagihan', [PortalController::class, 'tagihan'])->name('tagihan');
        Route::get('transaksi', [PortalController::class, 'transaksi'])->name('transaksi');
        Route::get('transaksi/{transaksi}', [PortalController::class, 'transaksiShow'])->name('transaksi.show');
        Route::get('notifikasi', [PortalController::class, 'notifikasi'])->name('notifikasi');
        Route::post('notifikasi/{notifikasi}/baca', [PortalController::class, 'bacaNotifikasi'])->name('notifikasi.baca');
        Route::post('notifikasi/baca-semua', [PortalController::class, 'bacaSemuaNotifikasi'])->name('notifikasi.baca-semua');
    });
