<?php

namespace App\Services\Report;

/**
 * Bukti pembayaran satu halaman A5 dalam PDF sederhana tanpa pustaka tambahan.
 * TBD: KT-92 format berkas bukti (usulan: PDF sederhana).
 * Huruf bawaan PDF (Helvetica) hanya mencakup Windows-1252; karakter lain diganti.
 */
class InvoicePdf
{
    // Ukuran kertas A5 dan jarak tepi dalam satuan titik PDF.
    protected const LEBAR = 420;

    protected const TINGGI = 595;

    protected const TEPI = 40;

    /** Perkiraan jumlah karakter nilai per baris pada ukuran 11. */
    private const BUNGKUS = 36;

    // Susun judul, daftar label dan nilai, lalu catatan dari atas ke bawah.
    /**
     * @param  array<string, string>  $baris  label => nilai
     */
    public function buat(string $judul, array $baris, string $catatan): string
    {
        $y = self::TINGGI - 60;
        $isi = $this->tulis('Ordexa', $y, 20, true);
        $y -= 26;
        $isi .= $this->tulis($judul, $y, 13, false);
        $y -= 16;
        $isi .= '0.8 w '.self::TEPI." {$y} m ".(self::LEBAR - self::TEPI)." {$y} l S\n";

        // Label di kiri, nilai di kanan; nilai panjang dipecah beberapa baris.
        foreach ($baris as $label => $nilai) {
            $y -= 22;
            $isi .= $this->tulis((string) $label, $y, 11, false);
            foreach (explode("\n", wordwrap($nilai, self::BUNGKUS, "\n", true)) as $i => $potong) {
                $y -= $i === 0 ? 0 : 14;
                $isi .= $this->tulis($potong, $y, 11, true, 160);
            }
        }

        $y -= 40;
        foreach (explode("\n", wordwrap($catatan, 62, "\n", true)) as $potong) {
            $isi .= $this->tulis($potong, $y, 9, false);
            $y -= 13;
        }

        return $this->dokumen($isi);
    }

    // Perintah PDF untuk menulis satu teks di posisi tertentu.
    protected function tulis(string $teks, int $y, int $ukuran, bool $tebal, int $x = self::TEPI): string
    {
        $huruf = $tebal ? 'F2' : 'F1';
        $teks = (string) iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', preg_replace('/[\x00-\x1F]+/', ' ', $teks));
        $teks = strtr($teks, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

        return "BT /{$huruf} {$ukuran} Tf {$x} {$y} Td ({$teks}) Tj ET\n";
    }

    // Rakit isi menjadi berkas PDF lengkap dengan daftar posisi objeknya.
    protected function dokumen(string $isi, int $tinggi = self::TINGGI): string
    {
        $objek = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::LEBAR.' '.$tinggi.'] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($isi)." >>\nstream\n{$isi}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $posisi = [];

        foreach ($objek as $i => $badan) {
            $posisi[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$badan}\nendobj\n";
        }

        $awalXref = strlen($pdf);
        $jumlah = count($objek) + 1;
        $pdf .= "xref\n0 {$jumlah}\n0000000000 65535 f \n";
        foreach ($posisi as $p) {
            $pdf .= sprintf("%010d 00000 n \n", $p);
        }

        return $pdf."trailer\n<< /Size {$jumlah} /Root 1 0 R >>\nstartxref\n{$awalXref}\n%%EOF\n";
    }
}
