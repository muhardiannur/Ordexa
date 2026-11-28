<?php

namespace App\Enums;

/** Status struk digital (orders.status_struk), 2.8. */
enum ReceiptStatus: string
{
    case Menunggu = 'menunggu';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Terkirim => 'Terkirim',
            self::Gagal => 'Gagal',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Terkirim => 'success',
            self::Gagal => 'error',
        };
    }
}
