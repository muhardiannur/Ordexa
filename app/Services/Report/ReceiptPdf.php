<?php

namespace App\Services\Report;

use App\Support\Format;

/**
 * Struk digital Customer sebagai lampiran email (KT-96). Satu halaman selebar A5 yang tingginya
 * mengikuti jumlah item, supaya pesanan panjang tidak terpotong.
 */
class ReceiptPdf extends InvoicePdf
{
    /** Posisi kolom harga di kanan. */
    private const KOLOM_HARGA = 300;

    // Susun baris dulu, lalu tentukan tinggi kertas dari jumlahnya.
    /** @param  array<string, mixed>  $struk  hasil App\Support\StrukPesanan::data */
    public function struk(array $struk): string
    {
        // Tiap entri: jarak dari baris sebelumnya lalu potongan [teks, ukuran, tebal, x].
        $baris = [[0, [[$struk['nama_usaha'], 16, true, self::TEPI]]]];

        if ($struk['alamat']) {
            foreach ($this->potong($struk['alamat'], 62) as $teks) {
                $baris[] = [14, [[$teks, 9, false, self::TEPI]]];
            }
        }

        // Keterangan transaksi.
        $jarak = 28;
        foreach ([
            'Kode pesanan' => $struk['kode_pesanan'],
            'Meja' => $struk['meja'],
            'Waktu' => Format::tanggal($struk['waktu']).', '.Format::jam($struk['waktu']),
            'Metode' => $struk['metode'],
            'Status bayar' => $struk['status_bayar'],
        ] as $label => $nilai) {
            $baris[] = [$jarak, [[$label, 11, false, self::TEPI], [$nilai, 11, true, 160]]];
            $jarak = 18;
        }

        // Item beserta pilihan dan catatannya.
        $jarak = 30;
        foreach ($struk['items'] as $item) {
            foreach ($this->potong($item['jumlah'].'× '.$item['nama_menu'], 38) as $i => $teks) {
                $potongan = [[$teks, 11, false, self::TEPI]];
                if ($i === 0) {
                    $potongan[] = [Format::rupiah($item['subtotal']), 11, false, self::KOLOM_HARGA];
                }
                $baris[] = [$i === 0 ? $jarak : 14, $potongan];
            }
            foreach (array_filter([$item['opsi'], $item['catatan'] ? 'Catatan: '.$item['catatan'] : null]) as $rincian) {
                foreach ($this->potong($rincian, 58) as $teks) {
                    $baris[] = [13, [[$teks, 9, false, self::TEPI + 12]]];
                }
            }
            $jarak = 20;
        }

        $baris[] = [30, [['Total', 13, true, self::TEPI], [Format::rupiah($struk['total']), 13, true, self::KOLOM_HARGA]]];

        if ($struk['catatan']) {
            foreach ($this->potong('Catatan pesanan: '.$struk['catatan'], 62) as $i => $teks) {
                $baris[] = [$i === 0 ? 24 : 13, [[$teks, 9, false, self::TEPI]]];
            }
        }

        $tinggi = max(self::TINGGI, array_sum(array_column($baris, 0)) + 120);
        $y = $tinggi - 60;
        $isi = '';

        foreach ($baris as [$turun, $potongan]) {
            $y -= $turun;
            foreach ($potongan as [$teks, $ukuran, $tebal, $x]) {
                $isi .= $this->tulis($teks, $y, $ukuran, $tebal, $x);
            }
        }

        return $this->dokumen($isi, $tinggi);
    }

    // Pecah teks panjang menjadi beberapa baris.
    /** @return list<string> */
    private function potong(string $teks, int $lebar): array
    {
        return explode("\n", wordwrap($teks, $lebar, "\n", true));
    }
}
