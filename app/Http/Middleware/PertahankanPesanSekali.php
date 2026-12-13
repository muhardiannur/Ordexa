<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permintaan latar (fetch JSON, misalnya cek notifikasi tiap 10 detik) tidak menghabiskan pesan sekali tampil,
 * supaya toast, banner sukses, dan galat form masih ada saat halaman berikutnya dimuat.
 */
class PertahankanPesanSekali
{
    // Hanya permintaan baca yang meminta JSON; halaman biasa tetap menghabiskan pesannya.
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->wantsJson() && $request->hasSession()) {
            $request->session()->reflash();
        }

        return $next($request);
    }
}
