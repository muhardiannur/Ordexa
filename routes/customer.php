<?php

use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\MenuController;
use App\Http\Controllers\Customer\OrderStatusController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\ReceiptController;
use App\Http\Controllers\Customer\TransactionHistoryController;
use Illuminate\Support\Facades\Route;

/*
 * Area Customer (tanpa akun). Prefix /{tenant} dengan middleware "tenant" (slug). Dimuat PALING AKHIR
 * supaya tidak menelan rute statis. block() mengantre permintaan dari sesi yang sama, supaya klik
 * ganda tidak membuat dua pesanan.
 */
Route::prefix('{tenant}')
    ->where(['tenant' => '[a-z0-9-]+', 'kode_meja' => '[^/]+', 'kode_pesanan' => 'ODX-[0-9]+', 'baris' => '[a-f0-9]+'])
    ->middleware('tenant')
    ->name('customer.')
    ->group(function () {
        // C-01, C-02, C-10. Alamat /{tenant} tanpa meja ditangani di bootstrap/app.php.
        Route::get('/meja/{kode_meja}', [MenuController::class, 'show'])->name('menu');

        // C-01: diperiksa berkala supaya harga di layar ikut berubah. Diantrekan per sesi agar tidak menimpa keranjang.
        Route::get('/menu-versi', [MenuController::class, 'version'])->middleware('throttle:status')->block(10, 10)->name('menu.version');

        // C-03 Keranjang
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart');
        Route::middleware('throttle:keranjang')->group(function () {
            Route::post('/keranjang', [CartController::class, 'store'])->block(10, 10)->name('cart.store');
            Route::patch('/keranjang/{baris}', [CartController::class, 'update'])->block(10, 10)->name('cart.update');
            Route::delete('/keranjang/{baris}', [CartController::class, 'destroy'])->block(10, 10)->name('cart.destroy');
        });

        // C-04 Checkout
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:pesan')->block(30, 20)->name('checkout.store');

        // C-05, C-06, C-08
        Route::prefix('bayar/{kode_pesanan}')->name('pay.')->group(function () {
            Route::get('/qris', [PaymentController::class, 'qris'])->name('qris');
            Route::get('/qris/status', [PaymentController::class, 'status'])->middleware('throttle:status')->name('status');
            Route::get('/qris/unduh', [PaymentController::class, 'download'])->name('download');
            Route::get('/kasir', [PaymentController::class, 'cash'])->name('cash');
            Route::get('/gagal', [PaymentController::class, 'failed'])->name('failed');
            Route::middleware('throttle:pesan')->group(function () {
                Route::post('/qris', [PaymentController::class, 'retry'])->block(30, 20)->name('retry');
                Route::post('/kasir', [PaymentController::class, 'switchToCash'])->block(10, 10)->name('switch');
                Route::post('/batal', [PaymentController::class, 'cancel'])->block(10, 10)->name('cancel');
            });
        });

        // C-07 Status Pesanan
        Route::get('/pesanan/{kode_pesanan}', [OrderStatusController::class, 'show'])->name('order.status');
        Route::get('/pesanan/{kode_pesanan}/status', [OrderStatusController::class, 'poll'])->middleware('throttle:status')->name('order.poll');

        // C-12 didaftarkan sebelum C-09 (I-24), lalu C-11 dan C-09.
        Route::get('/riwayat/akses', [TransactionHistoryController::class, 'access'])->name('history.access');
        Route::post('/riwayat/akses', [TransactionHistoryController::class, 'send'])->middleware('throttle:tautan')->name('history.send');
        Route::get('/riwayat', [TransactionHistoryController::class, 'index'])->name('history');
        Route::get('/riwayat/{kode_pesanan}', [ReceiptController::class, 'show'])->name('receipt');
        Route::post('/riwayat/{kode_pesanan}/struk', [ReceiptController::class, 'resend'])->middleware('throttle:pesan')->name('receipt.resend');
    });
