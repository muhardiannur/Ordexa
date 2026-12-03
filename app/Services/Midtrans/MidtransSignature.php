<?php

namespace App\Services\Midtrans;

/** signature_key notifikasi Midtrans: SHA512(order_id + status_code + gross_amount + server key). */
final class MidtransSignature
{
    // Hitung tanda tangan dengan rumus dari Midtrans.
    public static function buat(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.(string) config('midtrans.server_key'));
    }

    /** Tanpa server key tidak ada tanda tangan yang sah. */
    public static function cocok(string $diterima, string $orderId, string $statusCode, string $grossAmount): bool
    {
        return (string) config('midtrans.server_key') !== ''
            && hash_equals(self::buat($orderId, $statusCode, $grossAmount), $diterima);
    }
}
