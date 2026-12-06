<?php

namespace App\Services\Pawoon;

use SensitiveParameter;

/** T-04 Pilihan metode bayar untuk mencatat QRIS (GET /company-payment-methods). */
class PawoonPaymentMethodService
{
    // Hanya metode jenis ini yang bisa dipakai mencatat QRIS. TBD: KT-98.
    private const JENIS = ['custom', 'others'];

    // Kartu dan Tunai bawaan Pawoon juga terbaca "custom", jadi hanya bisa dikenali dari namanya.
    private const NAMA_BAWAAN = ['kartu', 'tunai'];

    // Semua panggilan lewat klien Pawoon.
    public function __construct(private readonly PawoonClient $client) {}

    // Jenis tidak bisa dipakai mengenali metode QRIS, jadi Owner yang memilih dari daftar ini.
    /**
     * @return list<array{id: string, nama: string}>
     *
     * @throws PawoonException
     */
    public function daftar(#[SensitiveParameter] string $accessToken): array
    {
        return collect($this->client->semuaHalaman('/company-payment-methods', [], $accessToken))
            ->filter(fn (array $baris): bool => filled($baris['id'] ?? null) && PawoonClient::belumDihapus($baris)
                && in_array($baris['type'] ?? null, self::JENIS, true)
                && ! in_array(mb_strtolower(trim((string) ($baris['name'] ?? ''))), self::NAMA_BAWAAN, true))
            ->map(fn (array $baris): array => ['id' => (string) $baris['id'], 'nama' => (string) ($baris['name'] ?? '')])
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()->all();
    }
}
