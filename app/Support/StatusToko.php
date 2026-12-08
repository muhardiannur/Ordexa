<?php

namespace App\Support;

use App\Enums\PosConnectionStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\PosIntegration;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * C-01 dan C-10: apakah toko boleh menerima pesanan. Alasan internal (langganan, penangguhan, POS)
 * sengaja disatukan menjadi "nonaktif" supaya tidak bocor ke pelanggan. Butuh tenant aktif.
 */
final class StatusToko
{
    public const NONAKTIF = 'nonaktif';

    public const TUTUP = 'tutup';

    // null berarti boleh memesan; selain itu jenis layar C-10 dan jam buka kembali.
    /** @return array{jenis: string, buka_lagi: ?CarbonImmutable}|null */
    public static function kendala(Tenant $tenant): ?array
    {
        if (self::nonaktif($tenant)) {
            return ['jenis' => self::NONAKTIF, 'buka_lagi' => null];
        }

        $sekarang = now();

        if (JamOperasional::sedangBuka($tenant->jam_operasional, $sekarang)) {
            return null;
        }

        $bukaLagi = JamOperasional::bukaBerikutnya($tenant->jam_operasional, $sekarang);

        // Tanpa satu pun hari buka tidak ada jam yang bisa dijanjikan. TBD: KT-119.
        return ['jenis' => $bukaLagi === null ? self::NONAKTIF : self::TUTUP, 'buka_lagi' => $bukaLagi];
    }

    // Toko mati di luar urusan jam: tenant, langganan, atau koneksi POS.
    public static function nonaktif(Tenant $tenant): bool
    {
        if ($tenant->status !== TenantStatus::Aktif) {
            return true;
        }

        $langganan = Subscription::terkini();

        if ($langganan === null || $langganan->status === SubscriptionStatus::Berakhir) {
            return true;
        }

        // Koneksi Gagal masih menerima pesanan, pengirimannya diulang nanti (KT-48).
        return ! in_array(PosIntegration::query()->first()?->status_koneksi, [PosConnectionStatus::Terhubung, PosConnectionStatus::Gagal], true);
    }
}
