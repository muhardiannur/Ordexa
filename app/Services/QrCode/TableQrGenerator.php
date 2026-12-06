<?php

namespace App\Services\QrCode;

use App\Models\Table;
use App\Models\Tenant;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\HtmlString;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Generator;

/**
 * Kode QR meja (MJA-2, MJA-3): kode unik, alamat tujuan, gambar untuk layar, PNG satu meja,
 * dan PDF cetak. PDF disusun sendiri (kotak vektor) supaya tajam dan tanpa pustaka tambahan.
 */
class TableQrGenerator
{
    // Huruf dan angka tanpa yang mudah tertukar (i, l, o, 0, 1). TBD: KT-113.
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const PANJANG_KODE = 12;

    // Ukuran lembar A4 dalam titik PDF; satu lembar berisi 4 kartu A6. TBD: KT-58.
    private const A4_LEBAR = 595;

    private const A4_TINGGI = 842;

    public const KARTU_PER_LEMBAR = 4;

    private const PETUNJUK = 'Scan untuk lihat menu & pesan';

    // Kode acak yang belum dipakai meja mana pun di seluruh platform.
    public function kodeBaru(): string
    {
        do {
            $kode = '';

            for ($i = 0; $i < self::PANJANG_KODE; $i++) {
                $kode .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
            }
        } while (Table::query()->withoutGlobalScope('tenant')->where('kode_qr', $kode)->exists());

        return $kode;
    }

    // Alamat yang dibuka pelanggan saat memindai.
    public function alamat(Tenant $tenant, Table $meja): string
    {
        return $tenant->alamatMenu().'/meja/'.$meja->kode_qr;
    }

    // Gambar untuk kartu meja di layar. Dirender mentah, jadi hanya dibuat di sini.
    public function svg(string $alamat, int $ukuran = 160): HtmlString
    {
        $svg = (string) (new Generator)->format('svg')->size($ukuran)->margin(0)->errorCorrection('M')->generate($alamat);

        return new HtmlString(trim((string) preg_replace('/^\s*<\?xml[^>]*\?>/', '', $svg)));
    }

    // Berkas unduhan satu meja: PNG hitam putih dengan tepi kosong empat kotak. TBD: KT-115.
    public function png(string $alamat, int $perKotak = 16): string
    {
        [$sisi, $gelap] = $this->kotak($alamat);
        $tepi = 4;
        $ukuran = ($sisi + 2 * $tepi) * $perKotak;

        $gambar = imagecreate($ukuran, $ukuran);
        imagecolorallocate($gambar, 255, 255, 255);
        $hitam = imagecolorallocate($gambar, 0, 0, 0);

        foreach ($gelap as [$x, $y]) {
            $kiri = ($x + $tepi) * $perKotak;
            $atas = ($y + $tepi) * $perKotak;
            imagefilledrectangle($gambar, $kiri, $atas, $kiri + $perKotak - 1, $atas + $perKotak - 1, $hitam);
        }

        ob_start();
        imagepng($gambar);

        return (string) ob_get_clean();
    }

    // PDF cetak: kartu disusun 2 x 2 per lembar A4 dengan garis potong tipis.
    /**
     * @param  list<array{nama: string, alamat: string}>  $kartu
     * @param  array{nama_usaha: bool, nomor_meja: bool, petunjuk: bool}  $isi
     */
    public function pdf(array $kartu, string $namaUsaha, array $isi): string
    {
        $lebar = self::A4_LEBAR / 2;
        $tinggi = self::A4_TINGGI / 2;
        $lembar = [];

        foreach (array_chunk($kartu, self::KARTU_PER_LEMBAR) as $kelompok) {
            $perintah = '0.7 G 0.5 w '.$lebar.' 0 m '.$lebar.' '.self::A4_TINGGI.' l S 0 '.$tinggi.' m '.self::A4_LEBAR.' '.$tinggi." l S 0 G\n";

            foreach ($kelompok as $i => $satu) {
                $x = ($i % 2) * $lebar;
                $atas = self::A4_TINGGI - intdiv($i, 2) * $tinggi;
                $perintah .= $this->kartu($satu, $namaUsaha, $isi, $x, $atas, $lebar);
            }

            $lembar[] = $perintah;
        }

        return $this->dokumen($lembar);
    }

    // Isi satu kartu: nama usaha, QR, nomor meja, dan petunjuk, semuanya di tengah.
    private function kartu(array $satu, string $namaUsaha, array $isi, float $x, float $atas, float $lebar): string
    {
        $tengah = $x + $lebar / 2;
        $perintah = $isi['nama_usaha'] ? $this->teks($namaUsaha, $tengah, $atas - 62, 18, true, $lebar - 40) : '';

        [$sisi, $gelap] = $this->kotak($satu['alamat']);
        $ukuran = 200;
        $satuan = $ukuran / $sisi;
        $kiri = $tengah - $ukuran / 2;
        $puncak = $atas - 90;

        foreach ($gelap as [$kx, $ky]) {
            $perintah .= sprintf("%.3F %.3F %.3F %.3F re\n", $kiri + $kx * $satuan, $puncak - ($ky + 1) * $satuan, $satuan, $satuan);
        }

        $perintah .= "f\n";
        $perintah .= $isi['nomor_meja'] ? $this->teks($satu['nama'], $tengah, $puncak - $ukuran - 38, 22, true, $lebar - 40) : '';
        $perintah .= $isi['petunjuk'] ? $this->teks(self::PETUNJUK, $tengah, $puncak - $ukuran - 62, 11, false, $lebar - 40) : '';

        return $perintah;
    }

    // Matriks QR sebagai daftar kotak gelap.
    /** @return array{0: int, 1: list<array{0: int, 1: int}>} */
    private function kotak(string $alamat): array
    {
        $matriks = Encoder::encode($alamat, ErrorCorrectionLevel::M())->getMatrix()
            ?? throw new RuntimeException('Kode QR tidak bisa dibuat.');
        $gelap = [];

        for ($y = 0; $y < $matriks->getHeight(); $y++) {
            for ($x = 0; $x < $matriks->getWidth(); $x++) {
                if ($matriks->get($x, $y) === 1) {
                    $gelap[] = [$x, $y];
                }
            }
        }

        return [$matriks->getWidth(), $gelap];
    }

    // Teks di tengah; huruf dikecilkan bila lebih lebar dari kartu.
    private function teks(string $teks, float $tengah, float $y, int $ukuran, bool $tebal, float $maks): string
    {
        // Huruf bawaan PDF hanya mencakup Windows-1252; karakter lain diganti.
        $teks = (string) iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', preg_replace('/[\x00-\x1F]+/', ' ', $teks));
        $faktor = $this->lebarHuruf($teks) / 1000 * ($tebal ? 1.07 : 1);
        $ukuran = $faktor * $ukuran > $maks ? $maks / $faktor : $ukuran;
        $x = $tengah - $faktor * $ukuran / 2;
        $aman = strtr($teks, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

        return sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $tebal ? 'F2' : 'F1', $ukuran, $x, $y, $aman);
    }

    // Lebar teks Helvetica dalam seperseribu ukuran huruf, untuk memusatkan.
    private function lebarHuruf(string $teks): int
    {
        // Lebar karakter ASCII 32 sampai 126 menurut metrik Helvetica.
        static $lebar = [
            278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
            556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
            1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
            667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
            333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
            556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
        ];

        $jumlah = 0;

        foreach (str_split($teks) as $huruf) {
            $jumlah += $lebar[ord($huruf) - 32] ?? 556;
        }

        return max(1, $jumlah);
    }

    // Rakit berkas PDF beberapa lembar lengkap dengan daftar posisi objeknya.
    /** @param  list<string>  $lembar */
    private function dokumen(array $lembar): string
    {
        $objek = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $anak = [];
        $nomor = 5;

        foreach ($lembar as $isi) {
            $objek[$nomor] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::A4_LEBAR.' '.self::A4_TINGGI.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.($nomor + 1).' 0 R >>';
            $objek[$nomor + 1] = '<< /Length '.strlen($isi)." >>\nstream\n{$isi}endstream";
            $anak[] = "{$nomor} 0 R";
            $nomor += 2;
        }

        $objek[2] = '<< /Type /Pages /Kids ['.implode(' ', $anak).'] /Count '.count($anak).' >>';
        ksort($objek);

        $pdf = "%PDF-1.4\n";
        $posisi = [];

        foreach ($objek as $i => $badan) {
            $posisi[] = strlen($pdf);
            $pdf .= "{$i} 0 obj\n{$badan}\nendobj\n";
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
