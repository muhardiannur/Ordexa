<?php

use App\Http\Controllers\Owner\AccountController;
use App\Http\Controllers\Owner\BusinessProfileController;
use App\Http\Controllers\Owner\MenuCategoryController;
use App\Http\Controllers\Owner\MenuController;
use App\Http\Controllers\Owner\MenuImportController;
use App\Http\Controllers\Owner\NotificationController;
use App\Http\Controllers\Owner\OnboardingController;
use App\Http\Controllers\Owner\OrderController;
use App\Http\Controllers\Owner\PosConnectionController;
use App\Http\Controllers\Owner\PosMappingController;
use App\Http\Controllers\Owner\ReportController;
use App\Http\Controllers\Owner\SubscriptionController;
use App\Http\Controllers\Owner\TableController;
use Illuminate\Support\Facades\Route;

/*
 * Area Owner. Controller di app/Http/Controllers/Owner/.
 * "tenant" memasang tenant aktif, "tenant.active" mengeluarkan tenant yang ditangguhkan,
 * "subscription.active" mengalihkan langganan Berakhir ke T-13 (T-13 dan notifikasi dikecualikan).
 */
Route::prefix('dashboard')
    ->middleware(['auth', 'role:owner', 'tenant.active', 'tenant', 'subscription.active'])
    ->group(function (): void {
        // P-06 selama setup belum tuntas; T-01 menyusul di Sprint 4.
        Route::get('/', OnboardingController::class)->name('dashboard');

        // T-05 Menu dan T-06 Form Item Menu. Rute impor didaftarkan sebelum {menu}.
        Route::prefix('menu')->group(function (): void {
            Route::get('/', [MenuController::class, 'index'])->name('menu.index');
            Route::get('/baru', [MenuController::class, 'create'])->name('menu.create');
            // T-06: data terbaru produk Pawoon yang dipilih di form.
            Route::get('/produk-pos/{idProduk}', [MenuController::class, 'posProduct'])->middleware('throttle:30,1')->name('menu.pos-product');
            Route::post('/', [MenuController::class, 'store'])->name('menu.store');

            // T-05 Kelola Kategori (modal).
            Route::prefix('kategori')->whereNumber('kategori')->group(function (): void {
                Route::post('/', [MenuCategoryController::class, 'store'])->name('menu.categories.store');
                Route::put('/{kategori}', [MenuCategoryController::class, 'update'])->name('menu.categories.update');
                Route::delete('/{kategori}', [MenuCategoryController::class, 'destroy'])->name('menu.categories.destroy');
            });

            // Modal Impor Menu dari Pawoon (MNU-7), hanya saat POS terhubung.
            Route::prefix('impor')->middleware('pos.connected')->group(function (): void {
                Route::get('/produk', [MenuImportController::class, 'products'])->middleware('throttle:pos')->name('menu.import.products');
                Route::post('/', [MenuImportController::class, 'store'])->name('menu.import.store');
            });

            Route::whereNumber('menu')->group(function (): void {
                Route::get('/{menu}/ubah', [MenuController::class, 'edit'])->name('menu.edit');
                Route::put('/{menu}', [MenuController::class, 'update'])->name('menu.update');
                Route::patch('/{menu}/tersedia', [MenuController::class, 'availability'])->name('menu.availability');
                Route::delete('/{menu}', [MenuController::class, 'destroy'])->name('menu.destroy');
            });
        });

        // T-07 Meja & QR dan T-08 Cetak Kode QR.
        Route::prefix('meja')->group(function (): void {
            Route::get('/', [TableController::class, 'index'])->name('tables.index');
            Route::post('/', [TableController::class, 'store'])->name('tables.store');
            Route::get('/cetak', [TableController::class, 'print'])->name('tables.print');

            Route::whereNumber('meja')->group(function (): void {
                Route::put('/{meja}', [TableController::class, 'update'])->name('tables.update');
                Route::delete('/{meja}', [TableController::class, 'destroy'])->name('tables.destroy');
                Route::get('/{meja}/qr', [TableController::class, 'qr'])->name('tables.qr');
            });
        });

        // T-13. Dikecualikan dari "subscription.active": bisa dibuka saat langganan berakhir.
        Route::prefix('langganan')->withoutMiddleware('subscription.active')->group(function (): void {
            Route::get('/', [SubscriptionController::class, 'index'])->name('subscription.index');
            Route::post('/bayar/qris', [SubscriptionController::class, 'payWithQris'])->middleware('throttle:bayar')->name('subscription.pay');
            Route::get('/bukti/{payment}', [SubscriptionController::class, 'receipt'])->whereNumber('payment')->name('subscription.receipt');
        });

        // T-12 Profil Usaha.
        Route::prefix('profil')->group(function (): void {
            Route::get('/', [BusinessProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/', [BusinessProfileController::class, 'update'])->name('profile.update');
        });

        // T-16 Akun Saya: nama, email masuk, dan kata sandi Owner.
        Route::prefix('akun')->group(function (): void {
            Route::get('/', [AccountController::class, 'edit'])->name('account.edit');
            Route::put('/', [AccountController::class, 'update'])->middleware('throttle:akun')->name('account.update');
            Route::put('/sandi', [AccountController::class, 'updatePassword'])->middleware('throttle:akun')->name('account.password');

            // Konfirmasi email baru: tautan dari email hanya berlaku untuk pemilik akun yang sedang masuk.
            Route::post('/email/kirim-ulang', [AccountController::class, 'resendEmailVerification'])->middleware('throttle:akun')->name('account.email.resend');
            Route::delete('/email', [AccountController::class, 'cancelEmailChange'])->middleware('throttle:akun')->name('account.email.cancel');
            Route::get('/email/{pengguna}/{hash}', [AccountController::class, 'verifyEmail'])
                ->whereNumber('pengguna')->where('hash', '[a-f0-9]{40}')
                ->middleware('throttle:akun')->name('account.email.verify');
        });

        // T-04 Koneksi POS. Rute yang memanggil Pawoon dari isian dibatasi per akun.
        Route::prefix('pos')->group(function (): void {
            Route::get('/', [PosConnectionController::class, 'index'])->name('pos.index');
            Route::post('/kredensial', [PosConnectionController::class, 'storeCredentials'])->middleware('throttle:pos')->name('pos.credentials');
            Route::post('/pengaturan', [PosConnectionController::class, 'storeSettings'])->middleware('throttle:pos')->name('pos.settings');
            Route::delete('/', [PosConnectionController::class, 'destroy'])->name('pos.disconnect');

            // T-14 Pemetaan Menu. Memperbarui produk butuh koneksi; sisanya cukup memakai cache.
            Route::get('/pemetaan', [PosMappingController::class, 'index'])->name('pos.mapping');
            Route::put('/pemetaan', [PosMappingController::class, 'save'])->name('pos.mapping.save');
            Route::post('/pemetaan/cocokkan', [PosMappingController::class, 'match'])->name('pos.mapping.match');
            Route::post('/pemetaan/produk', [PosMappingController::class, 'refresh'])->middleware(['pos.connected', 'throttle:pos'])->name('pos.mapping.refresh');
        });

        // T-02 Pesanan (sudah memuat bekas T-10 Riwayat) dan T-03 Detail. Hanya membaca; rute tetap didaftarkan sebelum {pesanan} (I-24).
        Route::prefix('pesanan')->group(function (): void {
            Route::get('/', [OrderController::class, 'index'])->name('orders.index');
            // Pembaruan otomatis T-02 (KT-52); didaftarkan sebelum {pesanan}.
            Route::get('/pembaruan', [OrderController::class, 'updates'])->middleware('throttle:120,1')->name('orders.updates');
            Route::get('/{pesanan}', [OrderController::class, 'show'])->whereNumber('pesanan')->name('orders.show');
            // Satu-satunya aksi Owner di pesanan: kirim ulang ke POS (baris Gagal Terkirim).
            Route::post('/{pesanan}/kirim-ulang', [OrderController::class, 'resend'])->middleware('throttle:30,1')->whereNumber('pesanan')->name('orders.resend');
        });

        // T-15 Panel Notifikasi: isi panel, tandai dibaca, dan buka satu notifikasi.
        Route::prefix('notifikasi')->withoutMiddleware('subscription.active')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->middleware('throttle:120,1')->name('notifications.index');
            Route::post('/baca', [NotificationController::class, 'readAll'])->name('notifications.read-all');
            Route::get('/{notifikasi}', [NotificationController::class, 'open'])->whereUuid('notifikasi')->name('notifications.open');
        });

        // T-09 Laporan Penjualan. Tanpa fitur laporan_penjualan di paket, rute 404 (KT-10); ekspor butuh fitur ekspor.
        Route::prefix('laporan')->middleware('fitur:laporan_penjualan')->group(function (): void {
            Route::get('/', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/ekspor', [ReportController::class, 'export'])->middleware(['fitur:ekspor', 'throttle:20,1'])->name('reports.export');
        });
    });
