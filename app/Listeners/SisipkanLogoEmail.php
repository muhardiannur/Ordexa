<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Logo di kepala email dikirim sebagai gambar sisipan (cid), supaya tampil tanpa bergantung
 * pada alamat APP_URL (aplikasi email tidak bisa mengambil gambar dari komputer lokal).
 * Berlaku untuk semua email yang memakai vendor/mail/html/header. Ditemukan otomatis oleh Laravel.
 */
class SisipkanLogoEmail
{
    private const BERKAS = 'images/logo-lockup.png';

    private const NAMA = 'logo-ordexa.png';

    /** Tidak mengembalikan apa pun: nilai false akan membatalkan pengiriman. */
    public function handle(MessageSending $event): void
    {
        $email = $event->message;
        $html = $email->getHtmlBody();
        $pola = '~src="[^"]*'.preg_quote(self::BERKAS, '~').'"~';

        if (! is_string($html) || ! preg_match($pola, $html) || ! is_file(public_path(self::BERKAS))) {
            return;
        }

        $logo = DataPart::fromPath(public_path(self::BERKAS), self::NAMA, 'image/png')->asInline();

        $email->addPart($logo);
        $email->html(preg_replace($pola, 'src="cid:'.$logo->getContentId().'"', $html), $email->getHtmlCharset() ?? 'utf-8');
    }
}
