<?php

namespace App\Enums;

/** Status koneksi POS (pos_integrations.status_koneksi), 2.6. TBD: KT-70 nilai database. */
enum PosConnectionStatus: string
{
    case BelumTerhubung = 'belum_terhubung';
    case Terhubung = 'terhubung';
    case Gagal = 'gagal';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::BelumTerhubung => 'Belum terhubung',
            self::Terhubung => 'Terhubung',
            self::Gagal => 'Gagal',
            self::Nonaktif => 'Nonaktif',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::BelumTerhubung => 'neutral',
            self::Terhubung => 'success',
            self::Gagal => 'error',
            self::Nonaktif => 'neutral',
        };
    }
}
