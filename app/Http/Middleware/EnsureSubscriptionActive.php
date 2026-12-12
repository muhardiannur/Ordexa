<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "subscription.active": langganan Berakhir hanya boleh membuka T-13 (rute langganan ada di luar
 * grup ini). Aktif dan Masa Tenggang lolos. Tenant tanpa langganan tidak dibatasi di sini. Dipasang sesudah "tenant".
 */
final class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $langganan = Subscription::terkini();

        if ($langganan?->status !== SubscriptionStatus::Berakhir) {
            return $next($request);
        }

        // teks sendiri: tidak ada di Figma
        $pesan = $langganan->masa_coba
            ? 'Masa coba gratis sudah berakhir. Pilih paket untuk membuka halaman lain.'
            : 'Langgananmu sudah berakhir. Perpanjang dulu untuk membuka halaman lain.';

        return $request->expectsJson()
            ? response()->json(['message' => $pesan, 'tautan' => route('subscription.index')], 402)
            : redirect()->route('subscription.index')->with('toast', ['variant' => 'warning', 'message' => $pesan]);
    }
}
