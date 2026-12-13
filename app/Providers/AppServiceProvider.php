<?php

namespace App\Providers;

use App\Support\TenantContext;
use App\View\Composers\DashboardComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu tenant aktif per request atau job; direset otomatis sesudahnya.
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.dashboard', DashboardComposer::class);

        // P-02 dan P-03 terbuka untuk umum: batasi per IP.
        RateLimiter::for('daftar', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        // Kode verifikasi email P-02; hitungannya terpisah dari kirim form daftar.
        RateLimiter::for('verifikasi', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('bayar', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->getKey() ?? $request->ip()));

        // Verifikasi kredensial dan pilihan outlet memanggil Pawoon: batasi per akun.
        RateLimiter::for('pos', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->getKey() ?? $request->ip()));

        // T-16 Akun Saya: batas kasar per akun; salah kata sandi punya batas sendiri yang tampil di form.
        RateLimiter::for('akun', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->getKey() ?? $request->ip()));

        // Area Customer: dibatasi per sesi; batas per IP longgar karena satu Wi-Fi kedai dipakai banyak orang.
        foreach (['keranjang' => [60, 600], 'pesan' => [10, 120], 'status' => [60, 1200], 'tautan' => [5, 60]] as $nama => [$perSesi, $perIp]) {
            RateLimiter::for($nama, fn (Request $request) => [
                Limit::perMinute($perSesi)->by('sesi:'.$request->session()->getId()),
                Limit::perMinute($perIp)->by('ip:'.$request->ip()),
            ]);
        }

        // migrate:fresh, refresh, reset, rollback, dan db:wipe ditolak di production.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Isian pengguna (nama usaha, nama) di email Markdown tidak boleh menjadi tautan atau HTML.
        Markdown::withSecuredEncoding();
    }
}
