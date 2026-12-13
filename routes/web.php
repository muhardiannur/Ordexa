<?php

use App\Http\Controllers\Owner\RegistrationController;
use App\Http\Controllers\PaymentStatusController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Rute per aktor (docs/struktur-kode.md 9). Rute statis didaftarkan sebelum /{tenant} milik Customer.

// P-01 Landing, P-02 dan P-03 Registrasi: tanpa middleware auth (I-16).
Route::get('/', [RegistrationController::class, 'landing'])->name('home');
Route::get('/daftar', [RegistrationController::class, 'account'])->middleware('guest')->name('register.account');
Route::post('/daftar', [RegistrationController::class, 'store'])->middleware(['guest', 'throttle:daftar'])->name('register.store');
// P-02 modal verifikasi email: periksa kode dan kirim ulang.
Route::middleware(['guest', 'throttle:verifikasi'])->group(function (): void {
    Route::post('/daftar/verifikasi', [RegistrationController::class, 'verify'])->name('register.verify');
    Route::post('/daftar/verifikasi/kirim-ulang', [RegistrationController::class, 'resendCode'])->name('register.resend');
});
Route::get('/daftar/paket', [RegistrationController::class, 'plan'])->name('register.plan');
Route::post('/daftar/paket', [RegistrationController::class, 'pay'])->middleware('throttle:bayar')->name('register.pay');

// Status untuk modal QRIS (P-03, T-13); pemiliknya diperiksa di controller.
Route::get('/pembayaran/{payment}/status', PaymentStatusController::class)
    ->whereNumber('payment')->middleware('throttle:60,1')->name('payment.status');

// Notifikasi Midtrans: tanpa auth dan CSRF (bootstrap/app.php); diamankan dengan tanda tangan.
Route::post('/webhook/midtrans', WebhookController::class)->middleware('throttle:120,1')->name('webhook.midtrans');

require __DIR__.'/auth.php';
require __DIR__.'/super_admin.php';
require __DIR__.'/owner.php';

require __DIR__.'/customer.php';
