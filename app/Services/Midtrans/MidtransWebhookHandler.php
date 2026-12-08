<?php

namespace App\Services\Midtrans;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Scopes\TenantScope;
use App\Models\Subscription;
use App\Services\Billing\SubscriptionBilling;
use App\Services\Order\PembayaranPesanan;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu-satunya jalan pembayaran menjadi lunas (docs/modul/customer/pembayaran.md 4).
 * Urutan: tanda tangan -> cari pembayaran -> tanya ulang status ke Midtrans -> cocokkan jumlah
 * -> terapkan sekali. Isi notifikasi hanya dipercaya untuk menemukan order ID.
 */
class MidtransWebhookHandler
{
    // Awalan order ID menunjukkan jenis pembayarannya.
    private const AWALAN = ['LGN' => PaymentType::Langganan, 'PSN' => PaymentType::Pesanan];

    // Klien Midtrans, penagihan langganan, pembayaran pesanan, dan pengatur tenant aktif.
    public function __construct(
        private readonly MidtransClient $midtrans,
        private readonly SubscriptionBilling $billing,
        private readonly PembayaranPesanan $pesanan,
        private readonly TenantContext $konteks,
    ) {}

    /**
     * Kode HTTP untuk Midtrans: 200 diterima (termasuk yang diabaikan), selain itu Midtrans
     * mengirim ulang notifikasinya.
     *
     * @param  array<string, mixed>  $notifikasi
     */
    public function handle(array $notifikasi): int
    {
        // Tolak notifikasi yang datanya tidak lengkap.
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $kunci) {
            if (! is_string($notifikasi[$kunci] ?? null)) {
                return 400;
            }
        }

        $orderId = $notifikasi['order_id'];

        // Tolak kalau tanda tangannya palsu.
        if (! MidtransSignature::cocok($notifikasi['signature_key'], $orderId, $notifikasi['status_code'], $notifikasi['gross_amount'])) {
            Log::warning('midtrans.tanda_tangan_salah', ['order_id' => mb_substr($orderId, 0, 64)]);

            return 403;
        }

        $jenis = self::AWALAN[strtok($orderId, '-') ?: ''] ?? null;
        // Tenant belum diketahui: dicari tanpa scope, lalu dipasang dari data yang dirujuk.
        $payment = Payment::query()->withoutGlobalScope('tenant')->where('referensi_gateway', $orderId)->first();

        if ($payment === null || $payment->jenis_pembayaran !== $jenis) {
            // Termasuk tombol uji notifikasi di dasbor Midtrans.
            Log::info('midtrans.order_tidak_dikenal', ['order_id' => mb_substr($orderId, 0, 64)]);

            return 200;
        }

        // Tanya ulang status ke Midtrans dan pastikan order serta jumlahnya cocok.
        try {
            $status = $this->midtrans->status($orderId);
        } catch (MidtransException) {
            return 502;
        }

        if (($status['order_id'] ?? null) !== $orderId) {
            Log::error('midtrans.order_tidak_cocok', ['order_id' => $orderId]);

            return 422;
        }

        if (! is_numeric($status['gross_amount'] ?? null) || (float) $status['gross_amount'] !== (float) $payment->jumlah) {
            Log::error('midtrans.jumlah_tidak_cocok', ['order_id' => $orderId, 'tercatat' => $payment->jumlah, 'midtrans' => $status['gross_amount'] ?? null]);

            return 422;
        }

        // Ubah status Midtrans menjadi status Ordexa.
        $baru = $this->petakan($status);

        if ($baru === null) {
            Log::warning('midtrans.status_diabaikan', ['order_id' => $orderId, 'status' => $status['transaction_status']]);

            return 200;
        }

        $rujukan = $jenis === PaymentType::Pesanan ? Order::class : Subscription::class;
        $idTenant = $rujukan::query()->withoutGlobalScope(TenantScope::class)
            ->whereKey($payment->id_pesanan_atau_langganan)->value('id_tenant');

        if ($idTenant === null) {
            Log::error('midtrans.rujukan_hilang', ['order_id' => $orderId]);

            return 200;
        }

        // Terapkan hasilnya atas nama tenant pemilik.
        $this->konteks->run((int) $idTenant, function () use ($jenis, $payment, $baru, $status): void {
            if ($baru === PaymentStatus::Dibayar) {
                $jenis === PaymentType::Pesanan
                    ? $this->pesanan->lunas($payment, $this->waktuBayar($status))
                    : $this->billing->activate($payment, $this->waktuBayar($status));

                return;
            }

            DB::transaction(function () use ($payment, $baru): void {
                $baris = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

                // Yang sudah lunas tidak pernah diturunkan oleh notifikasi yang datang terlambat.
                if ($baris->status_pembayaran !== PaymentStatus::Dibayar && $baru !== PaymentStatus::Menunggu) {
                    $baris->update(['status_pembayaran' => $baru]);
                }
            });
        });

        return 200;
    }

    // Terjemahan status transaksi Midtrans ke status pembayaran.
    /** @param  array<string, mixed>  $status */
    private function petakan(array $status): ?PaymentStatus
    {
        $fraud = $status['fraud_status'] ?? 'accept';

        return match ($status['transaction_status']) {
            'settlement', 'capture' => $fraud === 'accept' ? PaymentStatus::Dibayar : PaymentStatus::Menunggu,
            'pending' => PaymentStatus::Menunggu,
            'expire' => PaymentStatus::Kedaluwarsa,
            'deny', 'cancel', 'failure' => PaymentStatus::Gagal,
            default => null,
        };
    }

    /** Waktu Midtrans memakai WIB. @param  array<string, mixed>  $status */
    private function waktuBayar(array $status): Carbon
    {
        try {
            $waktu = $status['settlement_time'] ?? null;

            return is_string($waktu)
                ? Carbon::createFromFormat('Y-m-d H:i:s', $waktu, 'Asia/Jakarta')->setTimezone(config('app.timezone'))
                : now();
        } catch (Throwable) {
            return now();
        }
    }
}
