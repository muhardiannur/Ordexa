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

        // Sprint 4: /tenant (S-02), /tenant/{id} (S-03), /paket (S-04).
    });
