<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\Billing\SubscriptionBilling;
use App\Services\Midtrans\MidtransClient;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\MidtransFake;
use App\Services\Midtrans\MidtransSignature;
use App\Services\Midtrans\MidtransWebhookHandler;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;

/**
 * Alat uji pengembang untuk pembayaran sandbox (bukan fitur produk). Tanpa tunnel, --kirim
 * menggantikan notifikasi Midtrans: statusnya tetap ditanyakan ke Midtrans. --tunggu menunggu
 * sampai pembayaran tidak lagi pending di Midtrans (dibayar di simulator), lalu menjalankan --kirim.
 */
class UjiMidtrans extends Command
{
    protected $signature = 'ordexa:midtrans
        {order_id? : Kode referensi, mis. LGN-0007-1. Kosong = pembayaran terbaru}
        {--kirim : Jalankan webhook untuk order ini}
        {--tunggu : Tunggu sampai dibayar di simulator, lalu jalankan webhook otomatis}
        {--tiru= : Hanya MIDTRANS_FAKE=true: ubah status tiruan (settlement, expire, deny, ...)}';

    protected $description = 'Periksa atau proses satu pembayaran Midtrans sandbox (hanya pengembangan)';

    public function handle(MidtransClient $midtrans, MidtransWebhookHandler $handler, SubscriptionBilling $billing): int
    {
        if (app()->isProduction() || config('midtrans.is_production')) {
            $this->error('Perintah ini hanya untuk pengembangan dengan Midtrans sandbox.');

            return self::FAILURE;
        }

        $orderId = $this->argument('order_id');
        $payment = Payment::query()->withoutGlobalScope('tenant')
            ->whereNotNull('referensi_gateway')
            ->when($orderId, fn ($q) => $q->where('referensi_gateway', $orderId))
            ->latest('id_pembayaran')->first();

        if ($payment === null) {
            $this->error('Pembayaran tidak ditemukan.');

            return self::FAILURE;
        }

        $orderId = $payment->referensi_gateway;
        $this->line("Kode referensi : {$orderId}");
        $this->line('Di database    : '.$payment->status_pembayaran->label());

        if ($tiru = $this->option('tiru')) {
            if (! config('midtrans.fake') || ! isset(MidtransFake::STATUS[$tiru])) {
                $this->error('--tiru butuh MIDTRANS_FAKE=true dan salah satu: '.implode(', ', array_keys(MidtransFake::STATUS)));

                return self::FAILURE;
            }
            MidtransFake::set($orderId, $tiru, $payment->jumlah);
        }

        try {
            $status = $midtrans->status($orderId);
        } catch (MidtransException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line("Di Midtrans    : {$status['transaction_status']}");

        if (! config('midtrans.fake') && $status['transaction_status'] === 'pending') {
            if ($url = $billing->qrUrl($payment)) {
                $this->line('Bayar lewat    : https://simulator.sandbox.midtrans.com/v2/qris/index');
                $this->line("Tempel alamat  : {$url}");
            }
        }

        if ($this->option('tunggu') && $status['transaction_status'] === 'pending') {
            $status = $this->tunggu($midtrans, $payment, $orderId);
            if ($status === null) {
                return self::FAILURE;
            }
        }

        if (! $this->option('kirim') && ! $this->option('tunggu')) {
            return self::SUCCESS;
        }

        $notifikasi = [
            'order_id' => $orderId,
            'status_code' => (string) $status['status_code'],
            'gross_amount' => (string) $status['gross_amount'],
        ];
        $notifikasi['signature_key'] = MidtransSignature::buat(...array_values($notifikasi));

        $kode = $handler->handle($notifikasi);
        $this->line("Webhook        : HTTP {$kode}");
        $this->line('Di database    : '.Payment::query()->withoutGlobalScope('tenant')->find($payment->getKey())->status_pembayaran->label());

        return $kode === 200 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Cek status ke Midtrans tiap 3 detik sampai tidak lagi pending atau QR kedaluwarsa.
     *
     * @return array<string, mixed>|null
     */
    private function tunggu(MidtransClient $midtrans, Payment $payment, string $orderId): ?array
    {
        $this->newLine();
        $this->line('Menunggu pembayaran di simulator... (berhenti: Ctrl+C)');

        // Beri jeda sedikit setelah waktu habis supaya status expire dari Midtrans ikut terbaca.
        $batas = now()->addSeconds($payment->sisaDetik() + 15);

        while (now()->lessThan($batas)) {
            Sleep::for(3)->seconds();

            try {
                $status = $midtrans->status($orderId);
            } catch (MidtransException $e) {
                $this->warn('Gagal cek status, dicoba lagi: '.$e->getMessage());

                continue;
            }

            if ($status['transaction_status'] !== 'pending') {
                $this->line("Di Midtrans    : {$status['transaction_status']}");

                return $status;
            }
        }

        $this->error('QR sudah kedaluwarsa dan belum dibayar. Klik Coba Lagi di Ordexa, lalu jalankan perintah ini lagi.');

        return null;
    }
}
