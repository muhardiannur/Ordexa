<?php

namespace App\Enums;

/** Status pembayaran (payments.status_pembayaran), 2.2. TBD: KT-85 nilai database.
 * Riwayat tagihan T-13 menampilkan Dibayar sebagai "Lunas". */
enum PaymentStatus: string
{
    case Menunggu = 'menunggu';
    case Dibayar = 'dibayar';
    case Gagal = 'gagal';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Dibayar => 'Dibayar',
            self::Gagal => 'Gagal',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Dibayar => 'success',
            self::Gagal => 'error',
            self::Kedaluwarsa => 'error',
        };
    }
}
