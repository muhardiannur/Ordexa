<?php

use Illuminate\Support\Facades\Route;

/*
 * Area Super Admin. Controller di app/Http/Controllers/SuperAdmin/.
 * Tanpa konteks tenant: query lintas tenant memakai withoutGlobalScope secara eksplisit.
 */
Route::prefix('admin')
    ->middleware(['auth', 'role:super-admin'])
    ->group(function (): void {
        // Sementara sampai S-01 Ringkasan Penggunaan (Sprint 4).
        Route::view('/', 'placeholder', ['title' => 'Ringkasan Penggunaan'])->name('admin.dashboard');

        // Sementara sampai S-02 dan S-04 dibuat (Sprint 4). S-03 menyusul bersama daftar tenant.
        Route::view('/tenant', 'placeholder', ['title' => 'Tenant', 'icon' => 'building-2', 'isi' => 'Daftar tenant'])->name('admin.tenants.index');
        Route::view('/paket', 'placeholder', ['title' => 'Paket Langganan', 'icon' => 'layers', 'isi' => 'Paket langganan'])->name('admin.plans.index');
    });
