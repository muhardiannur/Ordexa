<?php

namespace App\Services\QrCode;

use Illuminate\Support\HtmlString;
use SimpleSoftwareIO\QrCode\Generator;

/**
 * qr_string Midtrans menjadi SVG untuk x-data.qr-code (Jenis QRIS). Hasilnya dirender mentah,
 * jadi hanya kelas di app/Services/QrCode yang boleh membuatnya.
 */
class QrisQrRenderer
{
    // Gambar QR dibuat di server dalam format SVG.
    public function svg(string $qrString): HtmlString
    {
        $svg = (string) (new Generator)->format('svg')->size(250)->margin(0)->errorCorrection('M')->generate($qrString);

        // Deklarasi XML tidak boleh ada di tengah dokumen HTML.
        return new HtmlString(trim((string) preg_replace('/^\s*<\?xml[^>]*\?>/', '', $svg)));
    }
}
