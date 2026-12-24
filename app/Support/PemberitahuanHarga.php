<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Menampung nama menu yang harganya berubah mengikuti Pawoon sampai T-05 atau T-14 dibuka.
 * Disimpan di cache per tenant karena harga juga berubah lewat job latar, yang tidak punya sesi.
 */
final class PemberitahuanHarga
{
    private const KUNCI = 'harga_berubah';

    private const SEBUT_NAMA = 3;

    private const SIMPAN_HARI = 7;

    // Tambahkan ke daftar yang belum ditampilkan.
    /** @param  list<string>  $nama */
    public static function catat(array $nama): void
    {
        if ($nama !== []) {
            Cache::put(self::kunci(), array_values(array_unique([...(array) Cache::get(self::kunci(), []), ...$nama])), now()->addDays(self::SIMPAN_HARI));
        }
    }

    // Banner peringatan sekali tampil, atau kosong bila tidak ada perubahan.
    /** @return array{jenis: string, message: string}|null */
    public static function banner(): ?array
    {
        $nama = (array) Cache::pull(self::kunci(), []);

        if ($nama === []) {
            return null;
        }

        $sebut = count($nama) <= self::SEBUT_NAMA ? ': '.implode(', ', $nama) : '';

        // teks sendiri: tidak ada di Figma sebelumnya
        return ['jenis' => 'warning', 'message' => Format::angka(count($nama))." menu mengikuti harga baru dari Pawoon{$sebut}."];
    }

    // Satu daftar untuk tiap tenant aktif.
    private static function kunci(): string
    {
        return self::KUNCI.':'.app(TenantContext::class)->id();
    }
}
