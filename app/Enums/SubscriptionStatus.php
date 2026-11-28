<?php

namespace App\Enums;

/** Status langganan (subscriptions.status), docs/data-dan-status.md 2.4.
 * Menunggu: baris pembelian yang belum dibayar; tidak pernah ditampilkan di UI. */
enum SubscriptionStatus: string
{
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case MasaTenggang = 'masa_tenggang';
    case Berakhir = 'berakhir';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Aktif => 'Aktif',
            self::MasaTenggang => 'Masa Tenggang',
            self::Berakhir => 'Berakhir',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Menunggu => 'neutral',
            self::Aktif => 'success',
            self::MasaTenggang => 'warning',
            self::Berakhir => 'error',
        };
    }
}
