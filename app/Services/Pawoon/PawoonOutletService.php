<?php

namespace App\Services\Pawoon;

use SensitiveParameter;

/** T-04 Pilihan outlet tujuan (GET /outlets). */
class PawoonOutletService
{
    // Semua panggilan lewat klien Pawoon.
    public function __construct(private readonly PawoonClient $client) {}

    // Semua outlet milik akun Pawoon, urut nama.
    /**
     * @return list<array{id: string, nama: string}>
     *
     * @throws PawoonException
     */
    public function daftar(#[SensitiveParameter] string $accessToken): array
    {
        return collect($this->client->semuaHalaman('/outlets', [], $accessToken))
            ->filter(fn (array $baris): bool => filled($baris['id'] ?? null) && PawoonClient::belumDihapus($baris))
            ->map(fn (array $baris): array => ['id' => (string) $baris['id'], 'nama' => (string) ($baris['name'] ?? '')])
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()->all();
    }
}
