<?php

namespace App\Http\Middleware;

use App\Support\LoginAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "tenant.active": Owner yang tenantnya ditangguhkan atau dinonaktifkan sesudah masuk
 * langsung dikeluarkan. Hanya melihat status TENANT, bukan status langganan: langganan
 * "berakhir" tetap boleh masuk (dibatasi ke T-13 oleh subscription.active).
 * TBD: KT-15 akses dasbor saat tenant ditangguhkan.
 */
final class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $reason = $user === null ? null : LoginAccess::refusal($user);

        if ($reason !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['auth' => $reason]);
        }

        return $next($request);
    }
}
