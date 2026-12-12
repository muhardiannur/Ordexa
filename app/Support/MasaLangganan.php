<?php

namespace App\Support;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * Hitungan tanggal masa langganan Owner. tanggal_berakhir adalah hari terakhir yang masih tercakup,
 * masa tenggang dihitung dari hari sesudahnya (KT-11; masa coba tanpa tenggang), pengingat mulai 7 hari sebelumnya (KT-12).
 */
final class MasaLangganan
{
    // Hari terakhir masa tenggang: tanggal berakhir ditambah jumlah hari tenggang.
    public static function akhirTenggang(Subscription $langganan): Carbon
    {
        return $langganan->tanggal_berakhir->copy()->addDays((int) config('ordexa.langganan.tenggang_hari'));
    }

    // Sisa hari sampai tanggal berakhir, 0 pada hari terakhir; null bila tanggalnya belum ada.
    public static function sisaHari(Subscription $langganan): ?int
    {
        return $langganan->tanggal_berakhir === null ? null : (int) today()->diffInDays($langganan->tanggal_berakhir, false);
    }

    // Aktif dan sudah masuk jendela pengingat.
    public static function akanBerakhir(Subscription $langganan): bool
    {
        return $langganan->status === SubscriptionStatus::Aktif
            && $langganan->tanggal_berakhir !== null
            && self::sisaHari($langganan) <= (int) config('ordexa.langganan.pengingat_hari');
    }

    // Sisa hari masa coba yang ikut ditambahkan saat Owner membayar.
    public static function sisaCoba(Subscription $langganan): int
    {
        return max(0, self::sisaHari($langganan) ?? 0);
    }

    // Status yang seharusnya berlaku pada tanggal tertentu, tanpa mengubah apa pun.
    public static function statusPada(Subscription $langganan, ?Carbon $tanggal = null): SubscriptionStatus
    {
        $hari = ($tanggal ?? today())->copy()->startOfDay();

        return match (true) {
            $langganan->tanggal_berakhir === null => SubscriptionStatus::Aktif,
            $hari->lte($langganan->tanggal_berakhir) => SubscriptionStatus::Aktif,
            // Masa coba tidak punya masa tenggang.
            $langganan->masa_coba => SubscriptionStatus::Berakhir,
            $hari->lte(self::akhirTenggang($langganan)) => SubscriptionStatus::MasaTenggang,
            default => SubscriptionStatus::Berakhir,
        };
    }
}
