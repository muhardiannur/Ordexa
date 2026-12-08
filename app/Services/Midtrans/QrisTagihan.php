<?php

namespace App\Services\Midtrans;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

/**
 * Satu percobaan bayar QRIS: baris pembayaran, order ID Midtrans, dan gambar QR-nya.
 * Dipakai langganan (P-03, T-13) dan pesanan Customer (C-05). Butuh tenant aktif.
 */
class QrisTagihan
{
    /** Pembayaran yang sisa waktunya kurang dari ini tidak dipakai ulang (detik). */
    public const SISA_MINIMAL = 30;

    /** Order ID bisa sudah dipakai di Midtrans (mis. database lokal direset). */
    private const MAKS_COBA_ORDER_ID = 10;

    private const AWALAN = ['langganan' => 'LGN', 'pesanan' => 'PSN'];

    public function __construct(private readonly MidtransClient $midtrans) {}

    // Buat baris pembayaran lalu minta QR ke Midtrans.
    /** @throws MidtransException */
    public function buat(PaymentType $jenis, int $idRujukan, int $jumlah): Payment
    {
        $menit = (int) config('midtrans.qris_expiry');
        $percobaan = Payment::query()->where('jenis_pembayaran', $jenis)
            ->where('id_pesanan_atau_langganan', $idRujukan)->whereNotNull('referensi_gateway')->count();

        for ($i = 1; ; $i++) {
            $percobaan++;
            $orderId = sprintf('%s-%04d-%d', self::AWALAN[$jenis->value], $idRujukan, $percobaan);

            if (Payment::query()->where('referensi_gateway', $orderId)->exists()) {
                continue;
            }

            // Baris dibuat sebelum charge supaya notifikasi secepat apa pun menemukannya.
            $payment = Payment::query()->create([
                'id_pesanan_atau_langganan' => $idRujukan,
                'jenis_pembayaran' => $jenis,
                'metode' => PaymentMethod::Qris,
                'status_pembayaran' => PaymentStatus::Menunggu,
                'jumlah' => $jumlah,
                'referensi_gateway' => $orderId,
                'waktu_kedaluwarsa' => now()->addMinutes($menit),
            ]);

            try {
                $qr = $this->midtrans->chargeQris($orderId, $jumlah, $menit);
            } catch (MidtransException $e) {
                $payment->update(['status_pembayaran' => PaymentStatus::Gagal]);

                if ($e->isDuplicateOrderId() && $i < self::MAKS_COBA_ORDER_ID) {
                    continue;
                }

                throw $e;
            }

            Cache::put($this->kunci($payment), $qr, $payment->waktu_kedaluwarsa);

            return $payment;
        }
    }

    /** qr_string pembayaran yang masih berlaku (disimpan di cache, tidak ada kolomnya). */
    public function qrString(Payment $payment): ?string
    {
        return Cache::get($this->kunci($payment))['qr_string'] ?? null;
    }

    /** URL gambar QR milik Midtrans, hanya untuk alat uji sandbox (Midtrans QRIS Simulator). */
    public function qrUrl(Payment $payment): ?string
    {
        return Cache::get($this->kunci($payment))['qr_url'] ?? null;
    }

    // QR tidak dibutuhkan lagi sesudah lunas.
    public function lupakan(Payment $payment): void
    {
        Cache::forget($this->kunci($payment));
    }

    private function kunci(Payment $payment): string
    {
        return "bayar.qr.{$payment->referensi_gateway}";
    }
}
