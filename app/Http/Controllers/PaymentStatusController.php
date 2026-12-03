<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Status pembayaran langganan untuk modal QRIS (P-03, T-13). Hanya membaca database: status
 * berubah lewat webhook. Hanya untuk pemiliknya (Owner yang masuk, atau sesi pendaftaran).
 */
class PaymentStatusController extends Controller
{
    // Dipanggil berkala oleh modal QRIS untuk mengecek sudah dibayar atau belum.
    public function __invoke(Request $request, int $payment): JsonResponse
    {
        // Cari pembayaran langganan dan tenant pemiliknya.
        $pembayaran = Payment::query()->withoutGlobalScope('tenant')
            ->where('jenis_pembayaran', PaymentType::Langganan)->find($payment);

        $idTenant = $pembayaran === null ? null : Subscription::query()->withoutGlobalScope(TenantScope::class)
            ->whereKey($pembayaran->id_pesanan_atau_langganan)->value('id_tenant');

        // Yang berhak: Owner yang sedang masuk atau tenant yang masih mendaftar di sesi ini.
        $pemilik = array_filter([
            $request->user()?->isOwner() ? $request->user()->id_tenant : null,
            $request->session()->get('daftar.tenant'),
        ]);

        // 404 juga untuk milik orang lain, supaya nomor pembayaran tidak bisa diraba.
        abort_unless($idTenant !== null && in_array((int) $idTenant, array_map(intval(...), $pemilik), true), 404);

        return response()->json(['status' => $pembayaran->statusTampil()->value])
            ->header('Cache-Control', 'no-store');
    }
}
