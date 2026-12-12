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
            self::MenungguPembayaran => 'Belum Dibayar',
            // Label sama dengan QRIS: di layar tidak ada beda, hanya nilai di database yang membedakan saluran bayar.
            self::MenungguPembayaranTunai => 'Belum Dibayar',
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
            self::Selesai => 'success',
            self::Dibatalkan => 'error',
        };
    }
}
