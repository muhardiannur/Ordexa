<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Jam operasional tenant (tenants.jam_operasional):
 * {"senin": {"buka": true, "mulai": "08:00", "selesai": "22:00"}, ...}. Hari libur = buka false.
 * Selesai lebih kecil dari mulai berarti tutup lewat tengah malam. TBD: KT-108.
 */
final class JamOperasional
{
    /** kunci tersimpan => label, berurutan seperti di T-12. */
    public const HARI = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    // Selalu mengembalikan tujuh hari; yang belum pernah diisi dianggap tutup tanpa jam.
    /**
     * @param  array<string, mixed>|null  $tersimpan
     * @return array<string, array{buka: bool, mulai: ?string, selesai: ?string}>
     */
    public static function lengkapi(?array $tersimpan): array
    {
        return collect(self::HARI)->map(fn (string $label, string $hari): array => [
            'buka' => (bool) ($tersimpan[$hari]['buka'] ?? false),
            'mulai' => $tersimpan[$hari]['mulai'] ?? null,
            'selesai' => $tersimpan[$hari]['selesai'] ?? null,
        ])->all();
    }

    // Apakah usaha sedang buka pada waktu itu, termasuk jam kemarin yang melewati tengah malam.
    /** @param  array<string, mixed>|null  $tersimpan */
    public static function sedangBuka(?array $tersimpan, CarbonInterface $waktu): bool
    {
        foreach ([-1, 0] as $geser) {
            $jendela = self::jendela($tersimpan, $waktu->toImmutable()->addDays($geser));

            if ($jendela !== null && $waktu >= $jendela[0] && $waktu < $jendela[1]) {
                return true;
            }
        }

        return false;
    }

    // Jam tutup sesi buka yang sedang berjalan untuk header C-01; null bila sedang tutup.
    /** @param  array<string, mixed>|null  $tersimpan */
    public static function tutupPada(?array $tersimpan, CarbonInterface $waktu): ?CarbonImmutable
    {
        foreach ([-1, 0] as $geser) {
            $jendela = self::jendela($tersimpan, $waktu->toImmutable()->addDays($geser));

            if ($jendela !== null && $waktu >= $jendela[0] && $waktu < $jendela[1]) {
                return $jendela[1];
            }
        }

        return null;
    }

    // Jam buka terdekat sesudah waktu itu untuk C-10 tenant tutup; null bila tidak ada hari buka.
    /** @param  array<string, mixed>|null  $tersimpan */
    public static function bukaBerikutnya(?array $tersimpan, CarbonInterface $waktu): ?CarbonImmutable
    {
        for ($geser = 0; $geser <= 7; $geser++) {
            $jendela = self::jendela($tersimpan, $waktu->toImmutable()->addDays($geser));

            if ($jendela !== null && $jendela[0] > $waktu) {
                return $jendela[0];
            }
        }

        return null;
    }

    // Jam mulai dan selesai pada satu tanggal; selesai yang lebih awal berarti besok paginya.
    /**
     * @param  array<string, mixed>|null  $tersimpan
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private static function jendela(?array $tersimpan, CarbonImmutable $tanggal): ?array
    {
        $hari = self::lengkapi($tersimpan)[array_keys(self::HARI)[$tanggal->dayOfWeekIso - 1]];

        if (! $hari['buka'] || $hari['mulai'] === null || $hari['selesai'] === null) {
            return null;
        }

        $mulai = $tanggal->setTimeFromTimeString($hari['mulai']);
        $selesai = $tanggal->setTimeFromTimeString($hari['selesai']);

        return [$mulai, $selesai > $mulai ? $selesai : $selesai->addDay()];
    }
}
