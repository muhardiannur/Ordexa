<?php

namespace App\Enums;

/** Status pesanan (orders.status_pesanan), docs/data-dan-status.md 2.1. */
enum OrderStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguPembayaranTunai = 'menunggu_pembayaran_tunai';
    case PesananDiterima = 'pesanan_diterima';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::MenungguPembayaranTunai => 'Menunggu Pembayaran Tunai',
            self::PesananDiterima => 'Pesanan Diterima',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'warning',
            self::MenungguPembayaranTunai => 'warning',
            self::PesananDiterima => 'info',
            self::Selesai => 'neutral',
            self::Dibatalkan => 'error',
        };
    }
}
