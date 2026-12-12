<?php

namespace App\Http\Middleware;

use App\Support\FiturPaket;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "fitur:<nama>": rute fitur yang tidak termasuk paket tenant mengembalikan 404 (KT-10),
 * karena fitur disembunyikan, bukan dikunci. Dipasang sesudah "tenant".
 */
final class EnsurePlanFeature
{
    public function handle(Request $request, Closure $next, string ...$fitur): Response
    {
        foreach ($fitur as $nama) {
            abort_unless(FiturPaket::punya($nama), 404);
        }

        return $next($request);
    }
}
