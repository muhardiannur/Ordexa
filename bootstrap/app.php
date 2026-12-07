<?php

use App\Http\Middleware\EnsurePosConnected;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\IdentifyTenant;
use App\Support\LoginAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'pos.connected' => EnsurePosConnected::class,
            'role' => EnsureRole::class,
            'tenant' => IdentifyTenant::class,
            'tenant.active' => EnsureTenantIsActive::class,
        ]);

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
    })->create();
