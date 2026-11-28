<?php

namespace App\Enums;

/** Jenis aksi sinkronisasi (sync_logs.jenis_aksi). */
enum SyncAction: string
{
    case KirimPesanan = 'kirim_pesanan';
    case KirimPembayaran = 'kirim_pembayaran';
    case BacaStatus = 'baca_status';

    public function label(): string
    {
        return match ($this) {
            self::KirimPesanan => 'Kirim pesanan',
            self::KirimPembayaran => 'Kirim pembayaran',
            self::BacaStatus => 'Baca status',
        };
    }
}
