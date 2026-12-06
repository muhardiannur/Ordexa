<?php

namespace App\Support;

/**
 * Menampung nama menu yang harganya berubah mengikuti Pawoon sampai T-05 atau T-14 dibuka.
 * Disimpan di sesi karena pembaruan juga terjadi lewat permintaan latar modal impor.
 */
final class PemberitahuanHarga
{
    private const KUNCI = 'harga_berubah';

    private const SEBUT_NAMA = 3;

    // Tambahkan ke daftar yang belum ditampilkan.
    /** @param  list<string>  $nama */
    public static function catat(array $nama): void
    {
        if ($nama !== []) {
            session()->put(self::KUNCI, array_values(array_unique([...(array) session()->get(self::KUNCI, []), ...$nama])));
        }
    }

    // Banner info sekali tampil, atau kosong bila tidak ada perubahan.
    /** @return array{jenis: string, message: string}|null */
    public static function banner(): ?array
    {
        $nama = (array) session()->pull(self::KUNCI, []);

        if ($nama === []) {
            return null;
        }

        $sebut = count($nama) <= self::SEBUT_NAMA ? ': '.implode(', ', $nama) : '';

        // teks sendiri: tidak ada di Figma sebelumnya
        return ['jenis' => 'info', 'message' => Format::angka(count($nama))." menu mengikuti harga baru dari Pawoon{$sebut}."];
    }
}
