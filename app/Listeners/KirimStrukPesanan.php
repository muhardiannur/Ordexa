<?php

namespace App\Listeners;

use App\Events\PesananLunas;
use App\Jobs\ResendDigitalReceipt;

/** Antrekan struk begitu pesanan lunas (PAY-6). */
class KirimStrukPesanan
{
    // Gagal mengantrekan atau mengirim tidak boleh menggagalkan webhook pembayaran.
    public function handle(PesananLunas $event): void
    {
        rescue(function () use ($event): void {
            ResendDigitalReceipt::dispatch($event->idTenant, $event->idPesanan);
        });
    }
}
