<?php

namespace App\Enums;

/** Status paket (subscription_plans.status_paket). */
enum PlanStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Nonaktif => 'neutral',
        };
    }
}
