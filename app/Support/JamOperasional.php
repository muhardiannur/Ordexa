<?php

namespace App\Support;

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
}
