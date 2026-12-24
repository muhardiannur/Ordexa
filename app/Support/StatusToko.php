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

    // Kalimat untuk C-03 dan C-04 bila pesanan belum bisa dikirim. Teks sendiri: tidak ada di Figma.
    public static function pesanKendala(Tenant $tenant): ?string
    {
        $kendala = self::kendala($tenant);

        return match ($kendala['jenis'] ?? null) {
            null => null,
            self::TUTUP => 'Sedang tutup, pesanan belum bisa dikirim.',
            default => 'Pemesanan belum tersedia. Silakan pesan langsung ke kasir.',
        };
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
