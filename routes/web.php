<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FarmBridgeController;

// Halaman Utama & Tampilan Aplikasi
Route::get('/', [FarmBridgeController::class, 'index'])->name('farmbridge.index');

// Switch Role Simulasi (Petani, Pembeli, Admin, Guest)
Route::post('/switch-role', [FarmBridgeController::class, 'switchRole'])->name('farmbridge.switch-role');

// Aksi Marketplace: Beli Produk (Dilarang untuk Petani)
Route::post('/buy-product', [FarmBridgeController::class, 'buyProduct'])->name('farmbridge.buy');

// Aksi Collective Order: Petani Ikut Kolektif -> Langsung Masuk Status SEDANG DIKEMAS (Packing)
Route::post('/contribute-demand', [FarmBridgeController::class, 'contributeDemand'])->name('farmbridge.contribute');

// Aksi Collective Order: Petani Mengubah Status Menjadi SEDANG DIKIRIM (Shipped)
Route::post('/ship-contribution', [FarmBridgeController::class, 'shipContribution'])->name('farmbridge.ship-contribution');

// Aksi Collective Order: Pembeli Konfirmasi Barang Sudah Diterima -> Selesai & Uang Otomatis Masuk ke Petani
Route::post('/confirm-receipt', [FarmBridgeController::class, 'confirmReceipt'])->name('farmbridge.confirm-receipt');

// Helper Simulasi SLA (Memajukan Hari untuk Uji Peringatan H+10 & Auto-Cancel H+14)
Route::post('/simulate-sla', [FarmBridgeController::class, 'simulateSla'])->name('farmbridge.simulate-sla');

// Aksi Petani: CRUD Barang Jualan Sendiri di Marketplace
Route::post('/create-listing', [FarmBridgeController::class, 'createListing'])->name('farmbridge.create-listing');
Route::post('/update-listing', [FarmBridgeController::class, 'updateListing'])->name('farmbridge.update-listing');
Route::post('/delete-listing', [FarmBridgeController::class, 'deleteListing'])->name('farmbridge.delete-listing');

// Aksi Pembeli: Buat Permintaan Pasokan Baru (Collective Order)
Route::post('/create-demand', [FarmBridgeController::class, 'createDemand'])->name('farmbridge.create-demand');

// Aksi Admin: Mengelola Komoditas & Harga Acuan Pasar
Route::post('/admin/commodities', [FarmBridgeController::class, 'storeCommodity'])->name('farmbridge.admin.commodities.store');
Route::post('/admin/commodities/update', [FarmBridgeController::class, 'updateCommodity'])->name('farmbridge.admin.commodities.update');
Route::post('/admin/commodities/toggle', [FarmBridgeController::class, 'toggleCommodity'])->name('farmbridge.admin.commodities.toggle');
Route::post('/admin/price-references', [FarmBridgeController::class, 'storePriceReference'])->name('farmbridge.admin.prices.store');
