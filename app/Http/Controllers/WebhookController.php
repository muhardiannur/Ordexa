<?php

namespace App\Http\Controllers;

use App\Services\Midtrans\MidtransWebhookHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Penerima notifikasi Midtrans (P-03, T-13; pesanan Customer di Sprint 3). Hanya meneruskan. */
class WebhookController extends Controller
{
    // Midtrans memanggil alamat ini; kode balasannya menentukan perlu kirim ulang atau tidak.
    public function __invoke(Request $request, MidtransWebhookHandler $handler): JsonResponse
    {
        $kode = $handler->handle($request->json()->all());

        return response()->json(['ok' => $kode === 200], $kode);
    }
}
