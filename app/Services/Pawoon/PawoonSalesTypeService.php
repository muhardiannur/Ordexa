<?php

namespace App\Services\Pawoon;

use SensitiveParameter;

/** T-04 Pilihan tipe penjualan (GET /company-sales-types). */
class PawoonSalesTypeService
{
    // Semua panggilan lewat klien Pawoon.
    public function __construct(private readonly PawoonClient $client) {}

    // Semua tipe penjualan; mode "online-order" dipakai untuk memilih bawaan "Open API" bila ada.
    /**
     * @return list<array{id: string, nama: string, mode: string}>
     *
     * @throws PawoonException
     */
    public function daftar(#[SensitiveParameter] string $accessToken): array
    {
        return collect($this->client->semuaHalaman('/company-sales-types', [], $accessToken))
            ->filter(fn (array $baris): bool => filled($baris['id'] ?? null) && PawoonClient::belumDihapus($baris))
            ->map(fn (array $baris): array => [
                'id' => (string) $baris['id'],
                'nama' => (string) ($baris['name'] ?? ''),
                'mode' => (string) ($baris['mode'] ?? ''),
            ])
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()->all();
    }
}
