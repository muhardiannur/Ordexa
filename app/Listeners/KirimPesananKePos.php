<?php

namespace App\Listeners;

use App\Events\PesananLunas;
use App\Jobs\SendOrderToPos;
use App\Models\Order;
use App\Support\TenantContext;

/** Antrekan pengiriman ke POS begitu pesanan lunas (POS-6). */
class KirimPesananKePos
{
    // Gagal mengantrekan tidak boleh menggagalkan webhook pembayaran; pesanan yang tertinggal
    // ditandai Gagal oleh PollPosTransactions supaya Owner bisa mengirim ulang.
    public function handle(PesananLunas $event): void
    {
        rescue(function () use ($event): void {
            app(TenantContext::class)->run($event->idTenant, function () use ($event): void {
                $pesanan = Order::query()->find($event->idPesanan);

                if ($pesanan !== null) {
                    SendOrderToPos::antrekan($pesanan);
                }
            });
        });
    }
}
