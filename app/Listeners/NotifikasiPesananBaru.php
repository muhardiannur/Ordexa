<?php

namespace App\Listeners;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\PesananLunas;
use App\Models\Order;
use App\Notifications\NewOrderNotification;
use App\Support\NotifikasiOwner;
use App\Support\TenantContext;

/** Beri tahu Owner begitu pesanan lunas (PSN-4): lewat webhook QRIS maupun konfirmasi tunai kasir. */
class NotifikasiPesananBaru
{
    // Gagal memberi tahu tidak boleh menggagalkan webhook pembayaran.
    public function handle(PesananLunas $event): void
    {
        rescue(function () use ($event): void {
            app(TenantContext::class)->run($event->idTenant, function () use ($event): void {
                $pesanan = Order::query()->find($event->idPesanan);

                if ($pesanan !== null) {
                    NotifikasiOwner::kirim(new NewOrderNotification($pesanan->kode_pesanan, $pesanan->nomor_meja, $pesanan->total_harga, $this->metode($pesanan)));
                }
            });
        });
    }

    // Metode bayar yang berhasil untuk teks notifikasi; tunai bila belum ada catatan QRIS.
    private function metode(Order $pesanan): string
    {
        $bayar = $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)->first();

        return $bayar?->metode === PaymentMethod::Qris ? 'QRIS' : 'tunai';
    }
}
