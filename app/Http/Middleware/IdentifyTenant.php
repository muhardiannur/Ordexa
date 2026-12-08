<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "tenant": menentukan tenant aktif selama satu request, dari slug {tenant} di URL
 * (Customer) atau dari akun Owner yang masuk. Harus berjalan SEBELUM route model binding
 * (lihat bootstrap/app.php), kalau tidak data milik tenant tidak ditemukan.
 */
final class IdentifyTenant
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('tenant');

        if ($slug !== null) {
            $tenant = $slug instanceof Tenant ? $slug : Tenant::query()->where('slug', $slug)->first();

            // QR yang menunjuk usaha tak dikenal mendapat layar C-10, bukan halaman 404 umum.
            if ($tenant === null && $request->routeIs('customer.menu')) {
                return response()->view('customer.error', ['jenis' => 'qr'], 404);
            }

            abort_if($tenant === null, 404);
        } else {
            $user = $request->user();
            abort_unless($user?->isOwner() && $user->tenant !== null, 403);
            $tenant = $user->tenant;
        }

        $request->attributes->set('tenant', $tenant);

        return $this->context->run($tenant, fn (): Response => $next($request));
    }
}
