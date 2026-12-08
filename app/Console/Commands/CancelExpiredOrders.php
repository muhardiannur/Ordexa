<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Scopes\TenantScope;
use App\Services\Order\PembayaranPesanan;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Throwable;

/** Membatalkan pesanan QRIS yang dibiarkan melewati batas waktu (C-08), per tenant. TBD: KT-31. */
class CancelExpiredOrders extends Command
{
    protected $signature = 'ordexa:batalkan-pesanan';

    protected $description = 'Batalkan pesanan QRIS yang tidak dibayar sampai batas waktu';

    public function handle(PembayaranPesanan $pembayaran, TenantContext $konteks): int
    {
        // Hanya tenant yang punya pesanan menunggu.
        $tenant = Order::query()->withoutGlobalScope(TenantScope::class)
            ->where('status_pesanan', OrderStatus::MenungguPembayaran)->distinct()->pluck('id_tenant');
        $jumlah = 0;

        foreach ($tenant as $idTenant) {
            $konteks->run((int) $idTenant, function () use ($pembayaran, &$jumlah): void {
                foreach (Order::query()->where('status_pesanan', OrderStatus::MenungguPembayaran)->lazyById() as $pesanan) {
                    // Satu pesanan bermasalah tidak boleh menghentikan yang lain.
                    try {
                        $jumlah += $pembayaran->batalkanBilaLewat($pesanan) ? 1 : 0;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });
        }

        $this->info("Pesanan dibatalkan: {$jumlah}");

        return self::SUCCESS;
    }
}
