<?php

use App\Http\Controllers\Owner\SubscriptionController;
use Illuminate\Support\Facades\Route;

/*
 * Area Owner. Controller di app/Http/Controllers/Owner/.
 * "tenant" memasang tenant aktif, "tenant.active" mengeluarkan tenant yang ditangguhkan.
 */
Route::prefix('dashboard')
    ->middleware(['auth', 'role:owner', 'tenant.active', 'tenant'])
    ->group(function (): void {
        // Sementara sampai P-06 Setup Awal (Sprint 2) dan T-01 Ringkasan (Sprint 4).
        Route::view('/', 'placeholder', ['title' => 'Ringkasan'])->name('dashboard');

        // T-13. Tetap di luar "subscription.active" (Sprint 4): bisa dibuka saat langganan berakhir.
        Route::prefix('langganan')->group(function (): void {
            Route::get('/', [SubscriptionController::class, 'index'])->name('subscription.index');
            Route::post('/bayar/qris', [SubscriptionController::class, 'payWithQris'])->middleware('throttle:bayar')->name('subscription.pay');
            Route::get('/bukti/{payment}', [SubscriptionController::class, 'receipt'])->whereNumber('payment')->name('subscription.receipt');
        });

        // Sprint 2: /profil (T-12), /pos (T-04), /menu (T-05, T-06), /pos/pemetaan (T-14), /meja (T-07, T-08).
        // Sprint 4: /pesanan (T-02, T-03; /pesanan/riwayat T-10 didaftarkan sebelum /pesanan/{id}), /laporan (T-09).
    });
