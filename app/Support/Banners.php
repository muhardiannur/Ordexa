<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Isi banner dasbor (design.md 9.4): header setup di atas page header, sisanya di bawahnya;
 * urutan error, peringatan, info; maksimal dua di luar header setup.
 */
final class Banners
{
    public const MAKSIMAL = 2;

    // TBD: KT-75 posisi banner sukses (B-06) tidak diurutkan di dokumen; disamakan dengan info.
    private const URUTAN = ['setup' => 0, 'error' => 1, 'warning' => 2, 'info' => 3, 'success' => 3];

    /**
     * Setiap banner: ['jenis' => 'setup', ...properti setup-banner] atau
     * ['jenis' => error|warning|info|success, 'message' => ..., 'actionLabel' => ...,
     * 'actionHref' => ... atau 'actionForm' => id form yang dikirim].
     * Nilai null dilewati, jadi controller boleh menulis kondisi langsung di dalam array.
     *
     * @param  iterable<array<string, mixed>|null>  $banners
     * @return list<array<string, mixed>>
     */
    public static function pilih(iterable $banners): array
    {
        [$setup, $lain] = collect($banners)
            ->filter()
            ->sortBy(fn (array $banner): int => self::URUTAN[$banner['jenis'] ?? '']
                ?? throw new InvalidArgumentException('Jenis banner tidak dikenal: '.($banner['jenis'] ?? '(kosong)')))
            ->partition(fn (array $banner): bool => $banner['jenis'] === 'setup');

        // Header setup tetap tampil sepanjang onboarding, jadi tidak mengurangi jatah banner pesan.
        return $setup->merge($lain->take(self::MAKSIMAL))->values()->all();
    }
}
