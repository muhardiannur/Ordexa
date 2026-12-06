<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Table;
use App\Models\Tenant;

/**
 * Kuota menu dan meja dari paket tenant aktif. Semua menu dihitung, termasuk yang habis (KT-93).
 * Penambahan wajib memanggil kunci() sebagai query pertama di dalam transaksi, supaya dua
 * permintaan bersamaan tidak melewati batas.
 */
final class KuotaPaket
{
    // Baris tenant dikunci sampai transaksi selesai.
    public static function kunci(): void
    {
        Tenant::query()->whereKey(app(TenantContext::class)->id())->lockForUpdate()->first();
    }

    // Paket yang sedang berlaku; tenant tanpa langganan dianggap tidak punya jatah.
    public static function paket(): ?SubscriptionPlan
    {
        return Subscription::terkini()?->paket;
    }

    // Sisa jatah menu; null berarti tanpa batas.
    public static function sisaMenu(): ?int
    {
        $paket = self::paket();

        return self::sisa($paket, $paket?->maksMenu(), fn () => Menu::query()->count());
    }

    // Sisa jatah meja; null berarti tanpa batas.
    public static function sisaMeja(): ?int
    {
        $paket = self::paket();

        return self::sisa($paket, $paket?->maksMeja(), fn () => Table::query()->count());
    }

    // Hitung sisa dari batas dan pemakaian, tidak pernah di bawah nol.
    private static function sisa(?SubscriptionPlan $paket, ?int $maks, callable $terpakai): ?int
    {
        if ($paket === null) {
            return 0;
        }

        return $maks === null ? null : max(0, $maks - $terpakai());
    }
}
