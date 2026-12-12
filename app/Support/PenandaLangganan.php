<?php

namespace App\Support;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;

/**
 * Penanda sisa masa aktif di top bar Owner (T-13): teks (dengan bagian yang ditebalkan), warna, dan tautan ajakannya.
 * Tampil untuk masa coba gratis maupun paket berbayar, supaya Owner langsung tahu sisa waktunya.
 */
final class PenandaLangganan
{
    /** Sisa hari saat kartu masa coba mulai berwarna peringatan. */
    private const COBA_HAMPIR_HABIS = 3;

    // null bila tenant belum punya langganan sama sekali. teks sendiri: tidak ada di Figma
    // label null berarti tanpa tombol (sisa waktu masih lama, tidak perlu mengajak bayar).
    /** @return array{teks: string, singkat: string, tebal: string, warna: string, label: ?string, tautan: string, coba: bool}|null */
    public static function penanda(?Subscription $langganan): ?array
    {
        if ($langganan === null) {
            return null;
        }

        return $langganan->masa_coba ? self::coba($langganan) : self::berbayar($langganan);
    }

    // Masa coba: tanpa masa tenggang, begitu lewat langsung berakhir. "pilih" membuka modal Pilih Paket di T-13.
    /** @return array<string, mixed> */
    private static function coba(Subscription $langganan): array
    {
        $sisa = max(0, MasaLangganan::sisaHari($langganan) ?? 0);

        [$teks, $singkat, $warna, $tebal] = match (true) {
            $langganan->status !== SubscriptionStatus::Aktif => ['Masa coba gratis sudah berakhir', 'Masa coba berakhir', 'error', 'sudah berakhir'],
            $sisa === 0 => ['Masa coba gratis berakhir hari ini', 'Berakhir hari ini', 'warning', 'berakhir hari ini'],
            default => ["Masa coba gratis, sisa {$sisa} hari", "Sisa {$sisa} hari", $sisa <= self::COBA_HAMPIR_HABIS ? 'warning' : 'neutral', "sisa {$sisa} hari"],
        };

        return ['teks' => $teks, 'singkat' => $singkat, 'tebal' => $tebal, 'warna' => $warna, 'label' => 'Pilih paket', 'tautan' => route('subscription.index', ['pilih' => 1]), 'coba' => true];
    }

    // Paket berbayar: netral saat masih lama, kuning di jendela pengingat (KT-12), merah saat masa tenggang atau berakhir.
    /** @return array<string, mixed> */
    private static function berbayar(Subscription $langganan): array
    {
        $paket = 'Paket '.$langganan->paket->nama_paket;
        $sisa = max(0, MasaLangganan::sisaHari($langganan) ?? 0);

        if ($langganan->status === SubscriptionStatus::MasaTenggang) {
            // Hari terakhir tenggang dihitung 0; sesudahnya status berpindah ke Berakhir lewat command terjadwal.
            $sisaTenggang = max(0, (int) today()->diffInDays(MasaLangganan::akhirTenggang($langganan), false));
            $tebal = $sisaTenggang === 0 ? 'tenggang habis hari ini' : "tenggang sisa {$sisaTenggang} hari";

            return self::susun("{$paket} berakhir, {$tebal}", $sisaTenggang === 0 ? 'Tenggang habis hari ini' : "Tenggang {$sisaTenggang} hari", $tebal, 'error', true);
        }

        if ($langganan->status !== SubscriptionStatus::Aktif) {
            return self::susun("{$paket} sudah berakhir", 'Paket berakhir', 'sudah berakhir', 'error', true);
        }

        $hampir = $sisa <= (int) config('ordexa.langganan.pengingat_hari');

        return $sisa === 0
            ? self::susun("{$paket} berakhir hari ini", 'Berakhir hari ini', 'berakhir hari ini', 'warning', true)
            : self::susun("{$paket} aktif, sisa {$sisa} hari", "Sisa {$sisa} hari", "sisa {$sisa} hari", $hampir ? 'warning' : 'neutral', $hampir);
    }

    /** @return array<string, mixed> */
    private static function susun(string $teks, string $singkat, string $tebal, string $warna, bool $denganTombol): array
    {
        return ['teks' => $teks, 'singkat' => $singkat, 'tebal' => $tebal, 'warna' => $warna, 'label' => $denganTombol ? 'Perpanjang' : null, 'tautan' => route('subscription.index'), 'coba' => false];
    }
}
