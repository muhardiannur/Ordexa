<?php

namespace App\Http\Middleware;

use App\Enums\PosConnectionStatus;
use App\Models\PosIntegration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias "pos.connected": impor dan pembaruan produk hanya saat integrasi Terhubung.
 * Dipasang sesudah "tenant".
 */
final class EnsurePosConnected
{
    public function handle(Request $request, Closure $next): Response
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi?->status_koneksi === PosConnectionStatus::Terhubung && $integrasi->pengaturanLengkap()) {
            return $next($request);
        }

        // teks sendiri: tidak ada di Figma
        $pesan = 'POS Kasir belum terhubung. Hubungkan dulu di Pengaturan POS Kasir.';

        return $request->expectsJson()
            ? response()->json(['message' => $pesan, 'tautan' => route('pos.index')], 409)
            : redirect()->route('pos.index')->with('toast', ['variant' => 'warning', 'message' => $pesan]);
    }
}
