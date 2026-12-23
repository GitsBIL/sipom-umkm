<?php

use App\Http\Controllers\Admin\BiayaOperasionalController as AdminBiayaController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\Admin\RekapDapurController as AdminRekapDapurController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\LaporanController as OwnerLaporanController;
use App\Http\Controllers\Owner\MenuController as OwnerMenuController;
use App\Http\Controllers\Owner\OwnerStafController;
use App\Http\Controllers\Owner\ZonaPengirimanController as OwnerZonaController;
use App\Http\Controllers\PublicOrderController;
use Illuminate\Support\Facades\Route;

// Area Publik Pelanggan (tanpa login)
Route::get('/', [PublicOrderController::class, 'home'])->name('public.home');
Route::post('/pesan', [PublicOrderController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('public.order.store');
Route::get('/pesanan-berhasil/{kode_pesanan}', [PublicOrderController::class, 'orderSuccess'])
    ->name('public.order.success');
Route::get('/lacak', [PublicOrderController::class, 'trackingForm'])->name('public.tracking');
Route::post('/lacak', [PublicOrderController::class, 'trackingSearch'])
    ->middleware('throttle:15,1')
    ->name('public.tracking.search');
Route::post('/pembayaran/unggah', [PublicOrderController::class, 'uploadBukti'])
    ->middleware('throttle:10,1')
    ->name('public.payment.upload');

// Autentikasi Staf (Admin & Owner)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Streaming Bukti Transfer Privat (Admin & Owner)
Route::get('/pembayaran/{pembayaran}/bukti', [AdminPembayaranController::class, 'showBukti'])
    ->middleware(['auth', 'role:admin,owner'])
    ->name('pembayaran.bukti');

// Area Admin (terkunci di server untuk role admin)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Pesanan PO, Status, Pengiriman & Ekspor (tanpa DELETE)
        Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/create', [AdminPesananController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan', [AdminPesananController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/cetak-rute', [AdminPesananController::class, 'printRute'])->name('pesanan.print-rute');
        Route::get('/pesanan/csv-rute', [AdminPesananController::class, 'exportRuteCsv'])->name('pesanan.csv-rute');
        Route::get('/pesanan/{pesanan}', [AdminPesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{pesanan}/status', [AdminPesananController::class, 'updateStatus'])->name('pesanan.update-status');
        Route::patch('/pesanan/{pesanan}/pelanggan', [AdminPesananController::class, 'updatePelanggan'])->name('pesanan.update-pelanggan');

        // Validasi Pembayaran
        Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/catat', [AdminPembayaranController::class, 'storeManual'])->name('pembayaran.store-manual');
        Route::patch('/pembayaran/{pembayaran}/verifikasi', [AdminPembayaranController::class, 'verify'])->name('pembayaran.verify');

        // Rekapitulasi Pesanan & Dapur + Ekspor
        Route::get('/rekap-dapur', [AdminRekapDapurController::class, 'index'])->name('rekap-dapur.index');
        Route::get('/rekap-dapur/cetak', [AdminRekapDapurController::class, 'print'])->name('rekap-dapur.print');
        Route::get('/rekap-dapur/csv', [AdminRekapDapurController::class, 'exportCsv'])->name('rekap-dapur.csv');

        // Pencatatan Biaya Operasional
        Route::get('/biaya', [AdminBiayaController::class, 'index'])->name('biaya.index');
        Route::get('/biaya/create', [AdminBiayaController::class, 'create'])->name('biaya.create');
        Route::post('/biaya', [AdminBiayaController::class, 'store'])->name('biaya.store');
        Route::get('/biaya/{biaya}/edit', [AdminBiayaController::class, 'edit'])->name('biaya.edit');
        Route::put('/biaya/{biaya}', [AdminBiayaController::class, 'update'])->name('biaya.update');
    });

// Area Owner (terkunci di server untuk role owner)
Route::prefix('owner')
    ->name('owner.')
    ->middleware(['auth', 'role:owner'])
    ->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');

        // Daftar Menu & Modal Bahan (non-destruktif, tanpa DELETE)
        Route::get('/menu', [OwnerMenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [OwnerMenuController::class, 'create'])->name('menu.create');
        Route::post('/menu', [OwnerMenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menu}/edit', [OwnerMenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{menu}', [OwnerMenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{menu}/toggle-status', [OwnerMenuController::class, 'toggleStatus'])->name('menu.toggle-status');

        // Area & Tarif Ongkir (non-destruktif, tanpa DELETE)
        Route::get('/zona', [OwnerZonaController::class, 'index'])->name('zona.index');
        Route::post('/zona', [OwnerZonaController::class, 'store'])->name('zona.store');
        Route::put('/zona/{zona}', [OwnerZonaController::class, 'update'])->name('zona.update');
        Route::patch('/zona/{zona}/status', [OwnerZonaController::class, 'toggleStatus'])->name('zona.toggle-status');

        // Kelola Staf Admin (non-destruktif, tanpa DELETE)
        Route::get('/staf', [OwnerStafController::class, 'index'])->name('staf.index');
        Route::post('/staf', [OwnerStafController::class, 'store'])->name('staf.store');
        Route::put('/staf/{user}', [OwnerStafController::class, 'update'])->name('staf.update');
        Route::patch('/staf/{user}/toggle', [OwnerStafController::class, 'toggle'])->name('staf.toggle');

        // Rekap Dapur (Hanya Lihat) & Laporan Laba Bersih
        Route::get('/laporan/rekap-dapur', [OwnerLaporanController::class, 'rekapDapur'])->name('laporan.rekap-dapur');
        Route::get('/laporan/rekap-dapur/cetak', [OwnerLaporanController::class, 'rekapDapurPrint'])->name('laporan.rekap-dapur.print');
        Route::get('/laporan/laba-rugi', [OwnerLaporanController::class, 'labaRugi'])->name('laporan.laba-rugi');
        Route::get('/laporan/laba-rugi/cetak', [OwnerLaporanController::class, 'labaRugiPrint'])->name('laporan.laba-rugi.print');
        Route::get('/laporan/laba-rugi/csv', [OwnerLaporanController::class, 'labaRugiCsv'])->name('laporan.laba-rugi.csv');
    });