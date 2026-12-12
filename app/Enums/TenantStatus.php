<?php

namespace App\Enums;

/** Status tenant (tenants.status), diubah manual Super Admin. docs/data-dan-status.md 2.5.
 * MenungguPembayaran: [Usulan] I-08, tidak tampil sebagai label di wireframe. */
enum TenantStatus: string
{
    case Aktif = 'aktif';
    case Ditangguhkan = 'ditangguhkan';
    case Nonaktif = 'nonaktif';
    case MenungguPembayaran = 'menunggu_pembayaran';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Ditangguhkan => 'Ditangguhkan',
            self::Nonaktif => 'Nonaktif',
            self::MenungguPembayaran => 'Menunggu Pembayaran',
        };
    }

    /** Warna x-feedback.badge (design.md 8.6). */
    public function color(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Ditangguhkan => 'warning',
            self::Nonaktif => 'neutral-dashed',
            self::MenungguPembayaran => 'warning',
        };
    }
}
