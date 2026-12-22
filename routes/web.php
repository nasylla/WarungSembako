<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\Admin\StokController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerProfileController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');

Route::get('/login', [AuthController::class, 'showBuyerLogin'])->name('login');
Route::post('/login', [AuthController::class, 'loginBuyer'])
    ->middleware('throttle:6,1')
    ->name('login.store');
Route::post('/register', [AuthController::class, 'registerBuyer'])->name('register');
Route::get('/pemilik/login', [AuthController::class, 'showOwnerLogin'])->name('pemilik.login');
Route::post('/pemilik/login', [AuthController::class, 'loginOwner'])
    ->middleware('throttle:6,1')
    ->name('pemilik.login.store');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
Route::post('/midtrans/notifications', MidtransNotificationController::class)
    ->name('midtrans.notifications');

Route::middleware(['auth', 'role:pembeli'])
    ->group(function (): void {
        Route::get('/beranda', [StorefrontController::class, 'home'])->name('pembeli.home');
        Route::redirect('/pembeli/beranda', '/beranda')->name('pembeli.legacy-home');

        Route::get('/profil', [BuyerProfileController::class, 'edit'])->name('pembeli.profile.edit');
        Route::put('/profil', [BuyerProfileController::class, 'update'])->name('pembeli.profile.update');
        Route::put('/profil/kata-sandi', [BuyerProfileController::class, 'updatePassword'])->name('pembeli.profile.password');
        Route::get('/profil/foto', [BuyerProfileController::class, 'photo'])->name('pembeli.profile.photo');
        Route::post('/profil/foto', [BuyerProfileController::class, 'updatePhoto'])->name('pembeli.profile.photo.update');
        Route::put('/profil/preferensi/pembayaran', [BuyerProfileController::class, 'updatePreferredPayment'])
            ->name('pembeli.profile.payment-preference');
        Route::put('/profil/preferensi/notifikasi-whatsapp', [BuyerProfileController::class, 'updateWhatsappPreference'])
            ->name('pembeli.profile.whatsapp-preference');

        Route::get('/keranjang', [CartController::class, 'index'])->name('pembeli.cart');
        Route::post('/keranjang/produk/{produk}', [CartController::class, 'add'])->name('pembeli.cart.add');
        Route::patch('/keranjang/item/{detailKeranjang}', [CartController::class, 'update'])->name('pembeli.cart.update');
        Route::delete('/keranjang/item/{detailKeranjang}', [CartController::class, 'remove'])->name('pembeli.cart.remove');

        Route::get('/checkout', [CheckoutController::class, 'create'])->name('pembeli.checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('pembeli.checkout.store');

        Route::get('/riwayat-pesanan', [OrderHistoryController::class, 'index'])->name('pembeli.orders.index');
        Route::get('/riwayat-pesanan/{pesanan}', [OrderHistoryController::class, 'show'])->name('pembeli.orders.show');
        Route::get('/riwayat-pesanan/{pesanan}/pembayaran/status', [OrderHistoryController::class, 'paymentStatus'])
            ->name('pembeli.orders.payment-status');
        Route::post('/riwayat-pesanan/{pesanan}/pembayaran/qris/ulang', [OrderHistoryController::class, 'retryQris'])
            ->name('pembeli.orders.qris.retry');
    });

Route::get('/katalog', [StorefrontController::class, 'catalog'])->name('pembeli.catalog');
Route::get('/produk/{produk}', [StorefrontController::class, 'show'])->name('pembeli.products.show');

Route::middleware(['auth', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
        Route::get('/produk/tambah', [ProdukController::class, 'create'])->name('produk.create');
        Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
        Route::get('/produk/{produk}', [ProdukController::class, 'show'])->name('produk.show');
        Route::get('/produk/{produk}/edit', [ProdukController::class, 'edit'])->name('produk.edit');
        Route::patch('/produk/{produk}', [ProdukController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{produk}', [ProdukController::class, 'destroy'])->name('produk.destroy');

        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::post('/stok/{produk}/mutasi', [StokController::class, 'mutate'])->name('stok.mutate');

        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::patch('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/{pesanan}/status', [PesananController::class, 'updateStatus'])->name('pesanan.status');
        Route::post('/pesanan/{pesanan}/konfirmasi-pembayaran', [PesananController::class, 'confirmPayment'])->name('pesanan.confirm-payment');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/unduh', [LaporanController::class, 'export'])->name('laporan.export');

        Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
        Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
    });
