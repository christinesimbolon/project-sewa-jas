<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\TestimoniController;
use App\Http\Controllers\TestimoniPublikController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/', [KatalogController::class, 'beranda'])->name('beranda');
Route::get('/katalog', [KatalogController::class, 'katalog'])->name('katalog');
Route::get('/jas/{jas}', [KatalogController::class, 'detail'])->name('jas.detail');

// Testimoni yang diisi langsung dari halaman website (tanpa login).
Route::post('/testimoni-publik', [TestimoniPublikController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('testimoni.publik');

/*
|--------------------------------------------------------------------------
| Autentikasi (customer & admin memakai form yang sama)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.proses');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.proses');

    // Lupa dan reset kata sandi
    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-kata-sandi', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Area customer (wajib login & role customer)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'customer'])->group(function () {
    // Keranjang
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::post('/keranjang/pilih', [KeranjangController::class, 'pilih'])->name('keranjang.pilih');
    Route::patch('/keranjang/{keranjang}', [KeranjangController::class, 'update'])->name('keranjang.update');
    Route::delete('/keranjang/{keranjang}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');
    Route::delete('/keranjang', [KeranjangController::class, 'kosongkan'])->name('keranjang.kosongkan');
    Route::post('/checkout', [KeranjangController::class, 'checkout'])->name('checkout');

    // Pesanan
    Route::get('/pesanan-saya', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan-saya/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan-saya/{pesanan}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');

    // Pembayaran
    Route::redirect('/pembayaran', '/pesanan-saya');
    Route::redirect('/pesanan', '/pesanan-saya');
    Route::redirect('/bayar', '/pesanan-saya');
    Route::get('/pembayaran/{pesanan}', [PembayaranController::class, 'show'])->name('pembayaran.show');
    Route::post('/pembayaran/{pesanan}', [PembayaranController::class, 'store'])->name('pembayaran.store');

    // Testimoni
    Route::post('/testimoni', [TestimoniController::class, 'store'])->name('testimoni.store');
});

/*
|--------------------------------------------------------------------------
| Area admin (wajib login & role admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin', '2fa'])->group(function () {
    Route::get('/2fa/setup', [Admin\TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/kirim-otp', [Admin\TwoFactorController::class, 'kirimOtp'])->name('2fa.kirim-otp');
    Route::post('/2fa/enable', [Admin\TwoFactorController::class, 'enable'])->name('2fa.enable');
    Route::get('/2fa/verify', [Admin\TwoFactorController::class, 'verify'])->name('2fa.verify');
    Route::post('/2fa/verify', [Admin\TwoFactorController::class, 'verifyPost'])->name('2fa.verify.post');
    Route::post('/2fa/disable', [Admin\TwoFactorController::class, 'disable'])->name('2fa.disable');

    Route::get('/', [Admin\SheetDashboardController::class, 'index'])->name('dashboard');
    Route::get('/database', [Admin\DashboardController::class, 'index'])->name('dashboard.database');
    Route::get('/sheet-dashboard', [Admin\SheetDashboardController::class, 'index'])->name('sheet-dashboard');
    Route::post('/sheet-dashboard/sinkron', [Admin\SheetDashboardController::class, 'sinkron'])->name('sheet-dashboard.sinkron');

    Route::resource('jas', Admin\JasController::class)
        ->except('show')
        ->parameters(['jas' => 'jas']);
    Route::resource('kategori', Admin\KategoriController::class)->only(['index', 'store', 'update', 'destroy']);

    // Verifikasi pembayaran
    Route::get('/verifikasi', [Admin\VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::post('/verifikasi/{pembayaran}/setujui', [Admin\VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
    Route::post('/verifikasi/{pembayaran}/tolak', [Admin\VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');

    // Pesanan
    Route::get('/pesanan', [Admin\PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{pesanan}', [Admin\PesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{pesanan}/kirim', [Admin\PesananController::class, 'kirim'])->name('pesanan.kirim');
    Route::post('/pesanan/{pesanan}/selesai', [Admin\PesananController::class, 'selesai'])->name('pesanan.selesai');
    Route::post('/pesanan/{pesanan}/batal', [Admin\PesananController::class, 'batal'])->name('pesanan.batal');

    // Pengguna
    Route::get('/pengguna', [Admin\PenggunaController::class, 'index'])->name('pengguna.index');
    Route::get('/pengguna/{user}', [Admin\PenggunaController::class, 'show'])->name('pengguna.show');
    Route::post('/pengguna/{user}/reset-kata-sandi', [Admin\PenggunaController::class, 'resetPassword'])
        ->name('pengguna.reset-password');

    // Testimoni manual (diisi langsung dari web)
    Route::get('/testimoni', [Admin\TestimoniController::class, 'index'])->name('testimoni.index');
    Route::post('/testimoni', [Admin\TestimoniController::class, 'store'])->name('testimoni.store');
    Route::delete('/testimoni/{testimoni}', [Admin\TestimoniController::class, 'destroy'])->name('testimoni.destroy');

    // Promo Bulan Ini (banner beranda yang bisa diganti admin tanpa ubah kode)
    Route::resource('promo', Admin\PromoController::class)->only(['index', 'store', 'update', 'destroy']);

    // Pengeluaran
    Route::get('/pengeluaran', [Admin\PengeluaranController::class, 'index'])->name('pengeluaran.index');
    Route::post('/pengeluaran', [Admin\PengeluaranController::class, 'store'])->name('pengeluaran.store');
    Route::get('/pengeluaran/{pengeluaran}/edit', [Admin\PengeluaranController::class, 'edit'])->name('pengeluaran.edit');
    Route::put('/pengeluaran/{pengeluaran}', [Admin\PengeluaranController::class, 'update'])->name('pengeluaran.update');
    Route::delete('/pengeluaran/{pengeluaran}', [Admin\PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');

    // Laporan
    Route::get('/laporan', [Admin\SheetDashboardController::class, 'laporan'])->name('laporan');

    // Ekspor Excel (.xlsx)
    Route::get('/ekspor', [Admin\EksporController::class, 'index'])->name('ekspor.index');
    Route::post('/ekspor/jalankan', [Admin\EksporController::class, 'jalankan'])->name('ekspor.jalankan');
    Route::get('/ekspor/unduh/{tanggal}/{file}', [Admin\EksporController::class, 'unduh'])->name('ekspor.unduh');
    Route::get('/ekspor/pesanan', [Admin\EksporController::class, 'pesanan'])->name('ekspor.pesanan');
    Route::get('/ekspor/pengguna', [Admin\EksporController::class, 'pengguna'])->name('ekspor.pengguna');
    Route::get('/ekspor/pembayaran', [Admin\EksporController::class, 'pembayaran'])->name('ekspor.pembayaran');
    Route::get('/ekspor/laporan', [Admin\EksporController::class, 'laporan'])->name('ekspor.laporan');
    Route::get('/ekspor/keuangan', [Admin\EksporController::class, 'keuangan'])->name('ekspor.keuangan');
    Route::get('/ekspor/pengeluaran', [Admin\EksporController::class, 'pengeluaran'])->name('ekspor.pengeluaran');
    Route::post('/ekspor/google', [Admin\EksporController::class, 'google'])->name('ekspor.google');
    Route::post('/ekspor/google-owner', [Admin\EksporController::class, 'googleOwner'])->name('ekspor.google-owner');
});