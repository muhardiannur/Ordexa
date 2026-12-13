<?php

use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsurePosConnected;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\PertahankanPesanSekali;
use App\Models\Table;
use App\Models\Tenant;
use App\Support\LoginAccess;
use App\Support\SesiPelanggan;
use App\Support\TenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'fitur' => EnsurePlanFeature::class,
            'pos.connected' => EnsurePosConnected::class,
            'role' => EnsureRole::class,
            'tenant' => IdentifyTenant::class,
            'subscription.active' => EnsureSubscriptionActive::class,
            'tenant.active' => EnsureTenantIsActive::class,
        ]);

        // Cek berkala di latar tidak boleh menghabiskan toast dan banner milik halaman berikutnya.
        $middleware->web(append: [PertahankanPesanSekali::class]);

        // Tenant harus terpasang sebelum route model binding mencari data milik tenant.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: IdentifyTenant::class);

        // Midtrans tidak membawa token CSRF; keasliannya diperiksa lewat tanda tangan.
        $middleware->validateCsrfTokens(except: ['webhook/midtrans']);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => LoginAccess::home($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kredensial Pawoon tidak boleh ikut disimpan ke sesi sebagai isian lama saat validasi gagal.
        $exceptions->dontFlash(['application_id', 'secret_key']);

        // Isian kata sandi T-16 juga tidak boleh tersimpan di sesi.
        $exceptions->dontFlash(['sandi_saat_ini', 'sandi_lama', 'sandi_baru', 'sandi_baru_confirmation']);

        // /{tenant} tanpa meja mendapat C-10 (KT-100). Sengaja tanpa rute, supaya alamat lain tidak ikut tertelan.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            $slug = $request->path();
            $milikTenant = $request->isMethod('GET') && preg_match('/^[a-z0-9-]+$/', $slug)
                && rescue(fn (): bool => Tenant::query()->where('slug', $slug)->exists(), false, false);

            return $milikTenant ? response()->view('customer.error', ['jenis' => 'qr'], 404) : null;
        });

        // 404 di bawah /{tenant}/... tetap berupa halaman Customer, bukan halaman error situs.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET') || $request->expectsJson() || ! preg_match('#^([a-z0-9-]+)/.+#', $request->path(), $cocok)) {
                return null;
            }

            $tenant = rescue(fn () => Tenant::query()->where('slug', $cocok[1])->first(), null, false);

            if ($tenant === null) {
                return null;
            }

            // Tombol kembali hanya ada bila meja dari QR terakhir masih diingat.
            $meja = $request->hasSession() ? SesiPelanggan::untuk($request->session(), $tenant)->meja() : null;
            $kode = $meja === null ? null : app(TenantContext::class)->run($tenant, fn () => Table::query()->find($meja)?->kode_qr);

            return response()->view('customer.error', [
                'jenis' => 'tidak-ditemukan',
                'urlMenu' => $kode === null ? null : route('customer.menu', [$tenant->slug, $kode]),
            ], 404);
        });
    })->create();
