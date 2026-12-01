<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FarmBridgeController;
use App\Http\Controllers\ProfileController;

// Halaman Utama Platform (terbuka untuk publik/pengunjung & pengguna login)
Route::get('/', [FarmBridgeController::class, 'index'])->name('farmbridge.index');

// Autentikasi (Login, Register, Logout)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Manajemen Akun & Profil (Petani / Pembeli / Admin)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/account', [ProfileController::class, 'updateAccount'])->name('profile.account.update');
    Route::post('/profile/farmer', [ProfileController::class, 'updateFarmerProfile'])
        ->middleware('role:farmer')
        ->name('profile.farmer.update');
    Route::post('/profile/buyer', [ProfileController::class, 'updateBuyerProfile'])
        ->middleware('role:buyer')
        ->name('profile.buyer.update');

    // Helper Simulasi SLA untuk pengujian timer 10 hari & 14 hari
    Route::post('/simulate-sla', [FarmBridgeController::class, 'simulateSla'])->name('farmbridge.simulate-sla');
});

// Fitur Khusus Petani (role:farmer)
Route::middleware(['auth', 'role:farmer'])->group(function () {
    Route::post('/create-listing', [FarmBridgeController::class, 'createListing'])->name('farmbridge.create-listing');
    Route::post('/update-listing', [FarmBridgeController::class, 'updateListing'])->name('farmbridge.update-listing');
    Route::post('/delete-listing', [FarmBridgeController::class, 'deleteListing'])->name('farmbridge.delete-listing');
    Route::post('/ship-order-item', [FarmBridgeController::class, 'shipOrderItem'])->name('farmbridge.ship-order-item');

    Route::post('/contribute-demand', [FarmBridgeController::class, 'contributeDemand'])->name('farmbridge.contribute');
    Route::post('/ship-contribution', [FarmBridgeController::class, 'shipContribution'])->name('farmbridge.ship-contribution');
});

// Fitur Khusus Pembeli (role:buyer)
Route::middleware(['auth', 'role:buyer'])->group(function () {
    Route::post('/buy-product', [FarmBridgeController::class, 'buyProduct'])->name('farmbridge.buy');
    Route::post('/confirm-order-receipt', [FarmBridgeController::class, 'confirmOrderReceipt'])->name('farmbridge.confirm-order-receipt');
    Route::post('/create-demand', [FarmBridgeController::class, 'createDemand'])->name('farmbridge.create-demand');
    Route::post('/confirm-receipt', [FarmBridgeController::class, 'confirmReceipt'])->name('farmbridge.confirm-receipt');
});

// Fitur Khusus Admin (role:admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('/admin/commodities', [FarmBridgeController::class, 'storeCommodity'])->name('farmbridge.admin.commodities.store');
    Route::post('/admin/commodities/update', [FarmBridgeController::class, 'updateCommodity'])->name('farmbridge.admin.commodities.update');
    Route::post('/admin/commodities/toggle', [FarmBridgeController::class, 'toggleCommodity'])->name('farmbridge.admin.commodities.toggle');
    Route::post('/admin/price-references', [FarmBridgeController::class, 'storePriceReference'])->name('farmbridge.admin.prices.store');
});
