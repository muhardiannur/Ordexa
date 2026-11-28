<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');                     // P-04
    Route::post('/masuk', [LoginController::class, 'store']);                                     // P-04
    Route::get('/lupa-sandi', [PasswordResetController::class, 'request'])->name('password.request'); // P-05
    Route::post('/lupa-sandi', [PasswordResetController::class, 'email'])->name('password.email');    // P-05
});

// P-07 sengaja tanpa "guest": tautan dari email tetap bisa dibuka walau sedang masuk.
Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
Route::post('/reset-sandi', [PasswordResetController::class, 'update'])->name('password.update');

Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout'); // sidebar
