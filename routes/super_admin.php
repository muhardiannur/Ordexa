<?php

use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\SubscriptionPlanController;
use App\Http\Controllers\SuperAdmin\TenantController;
use Illuminate\Support\Facades\Route;

/*
 * Area Super Admin. Controller di app/Http/Controllers/SuperAdmin/.
 * Tanpa konteks tenant: query lintas tenant memakai withoutGlobalScope secara eksplisit.
 */
Route::prefix('admin')
    ->middleware(['auth', 'role:super-admin'])
    ->group(function (): void {
        // S-01 Ringkasan Penggunaan.
        Route::get('/', DashboardController::class)->name('admin.dashboard');

        // S-02 Daftar Tenant, S-03 Detail Tenant, dan perubahan status lewat dialog konfirmasi.
        Route::prefix('tenant')->whereNumber('tenant')->group(function (): void {
            Route::get('/', [TenantController::class, 'index'])->name('admin.tenants.index');
            Route::get('/{tenant}', [TenantController::class, 'show'])->name('admin.tenants.show');
            Route::patch('/{tenant}/status', [TenantController::class, 'changeStatus'])->name('admin.tenants.status');
        });

        // S-04 Paket Langganan: buat, ubah, nonaktifkan atau aktifkan kembali.
        Route::prefix('paket')->whereNumber('paket')->group(function (): void {
            Route::get('/', [SubscriptionPlanController::class, 'index'])->name('admin.plans.index');
            Route::post('/', [SubscriptionPlanController::class, 'store'])->name('admin.plans.store');
            Route::put('/{paket}', [SubscriptionPlanController::class, 'update'])->name('admin.plans.update');
            Route::patch('/{paket}/status', [SubscriptionPlanController::class, 'toggleStatus'])->name('admin.plans.status');
        });
    });
