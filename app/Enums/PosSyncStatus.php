<?php

namespace App\Enums;

/** Status kirim ke POS (orders.status_sinkron_pos dan sync_logs.status), 2.3. Mengirim hanya sementara. */
enum PosSyncStatus: string
{
    case Mengirim = 'mengirim';
    case Berhasil = 'berhasil';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Mengirim => 'Mengirim…',
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Mengirim => 'info',
            self::Berhasil => 'success',
            self::Gagal => 'error',
        };
    }
}
