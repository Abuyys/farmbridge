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
        ->middleware('role:farmer,admin')
        ->name('profile.farmer.update');
    Route::post('/profile/buyer', [ProfileController::class, 'updateBuyerProfile'])
        ->middleware('role:buyer,admin')
        ->name('profile.buyer.update');

    // Helper Simulasi SLA, Deadline, & Jatuh Tempo Panen untuk pengujian
    Route::post('/simulate-sla', [FarmBridgeController::class, 'simulateSla'])->name('farmbridge.simulate-sla');
    Route::post('/simulate-deadline', [FarmBridgeController::class, 'simulateDemandDeadline'])->name('farmbridge.simulate-deadline');
    Route::post('/simulate-harvest-due', [FarmBridgeController::class, 'simulateHarvestDue'])->name('farmbridge.simulate-harvest-due');
});

// Fitur Petani (role:farmer atau admin)
Route::middleware(['auth', 'role:farmer,admin'])->group(function () {
    Route::post('/create-listing', [FarmBridgeController::class, 'createListing'])->name('farmbridge.create-listing');
    Route::post('/update-listing', [FarmBridgeController::class, 'updateListing'])->name('farmbridge.update-listing');
    Route::post('/delete-listing', [FarmBridgeController::class, 'deleteListing'])->name('farmbridge.delete-listing');
    Route::post('/ship-order-item', [FarmBridgeController::class, 'shipOrderItem'])->name('farmbridge.ship-order-item');
    Route::post('/dismiss-cancelled-order-alert', [FarmBridgeController::class, 'dismissCancelledOrderAlert'])->name('farmbridge.farmer.dismiss-cancelled-alert');

    Route::post('/contribute-demand', [FarmBridgeController::class, 'contributeDemand'])->name('farmbridge.contribute');
    Route::post('/ship-contribution', [FarmBridgeController::class, 'shipContribution'])->name('farmbridge.ship-contribution');
    Route::post('/cancel-contribution', [FarmBridgeController::class, 'cancelContribution'])->name('farmbridge.cancel-contribution');

    // Rencana Panen Mandiri (Harvest Plans)
    Route::post('/harvest-plans', [FarmBridgeController::class, 'storeHarvestPlan'])->name('farmbridge.harvest-plans.store');
    Route::post('/harvest-plans/update', [FarmBridgeController::class, 'updateHarvestPlan'])->name('farmbridge.harvest-plans.update');
    Route::post('/harvest-plans/delete', [FarmBridgeController::class, 'deleteHarvestPlan'])->name('farmbridge.harvest-plans.delete');
});

// Fitur Pembeli (role:buyer atau admin)
Route::middleware(['auth', 'role:buyer,admin'])->group(function () {
    Route::post('/buy-product', [FarmBridgeController::class, 'buyProduct'])->name('farmbridge.buy');
    Route::post('/cart/add', [FarmBridgeController::class, 'addToCart'])->name('farmbridge.cart.add');
    Route::post('/cart/update', [FarmBridgeController::class, 'updateCart'])->name('farmbridge.cart.update');
    Route::post('/cart/remove', [FarmBridgeController::class, 'removeFromCart'])->name('farmbridge.cart.remove');
    Route::post('/cart/checkout', [FarmBridgeController::class, 'checkoutCart'])->name('farmbridge.cart.checkout');
    Route::post('/cancel-order-item', [FarmBridgeController::class, 'cancelOrderItem'])->name('farmbridge.cancel-order-item');
    Route::post('/confirm-order-receipt', [FarmBridgeController::class, 'confirmOrderReceipt'])->name('farmbridge.confirm-order-receipt');
    Route::post('/create-demand', [FarmBridgeController::class, 'createDemand'])->name('farmbridge.create-demand');
    Route::post('/pay-demand', [FarmBridgeController::class, 'payDemand'])->name('farmbridge.pay-demand');
    Route::post('/confirm-receipt', [FarmBridgeController::class, 'confirmReceipt'])->name('farmbridge.confirm-receipt');
});

// Smart Matching & Chat Antar Petani - Pembeli (pengguna yang login)
Route::middleware('auth')->group(function () {
    Route::post('/generate-matches', [FarmBridgeController::class, 'generateMatches'])->name('farmbridge.generate-matches');
    Route::get('/payments/{payment}', [FarmBridgeController::class, 'showPayment'])->name('farmbridge.payments.show');
    Route::post('/payments/{payment}/complete', [FarmBridgeController::class, 'completePayment'])->name('farmbridge.payments.complete');
    Route::post('/chat/send', [FarmBridgeController::class, 'sendChatMessage'])->name('farmbridge.chat.send');
    Route::get('/chat/messages', [FarmBridgeController::class, 'fetchChatMessages'])->name('farmbridge.chat.messages');
});

// Fitur Khusus Admin (role:admin)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('/admin/commodities', [FarmBridgeController::class, 'storeCommodity'])->name('farmbridge.admin.commodities.store');
    Route::post('/admin/commodities/update', [FarmBridgeController::class, 'updateCommodity'])->name('farmbridge.admin.commodities.update');
    Route::post('/admin/commodities/toggle', [FarmBridgeController::class, 'toggleCommodity'])->name('farmbridge.admin.commodities.toggle');
    Route::post('/admin/price-references', [FarmBridgeController::class, 'storePriceReference'])->name('farmbridge.admin.prices.store');
    Route::post('/admin/pihps/sync', [FarmBridgeController::class, 'syncBiPihps'])->name('farmbridge.pihps.sync');
    Route::post('/admin/pihps/import', [FarmBridgeController::class, 'importBiPihps'])->name('farmbridge.pihps.import');
    Route::post('/admin/listings/toggle', [FarmBridgeController::class, 'toggleListingStatus'])->name('farmbridge.admin.listings.toggle');
    Route::post('/admin/users/reset-password', [FarmBridgeController::class, 'resetUserPassword'])->name('farmbridge.admin.users.reset-password');
});
