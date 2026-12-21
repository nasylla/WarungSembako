<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerProfileController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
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
    });

Route::get('/katalog', [StorefrontController::class, 'catalog'])->name('pembeli.catalog');
Route::get('/produk/{produk}', [StorefrontController::class, 'show'])->name('pembeli.products.show');

Route::middleware(['auth', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function (): void {
        Route::view('/dashboard', 'pemilik.dashboard')->name('dashboard');
    });
