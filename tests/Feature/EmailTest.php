<?php

namespace Tests\Feature;

use App\Mail\AccountEmailChangedMail;
use App\Mail\ActivationMail;
use App\Mail\NewEmailVerificationMail;
use App\Mail\PasswordChangedMail;
use App\Mail\PasswordResetMail;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Email Sprint 1.7: tema tunggal, isi, dan keamanan isian pengguna. */
class EmailTest extends TestCase
{
    private const RESET_URL = 'https://ordexa.test/reset-sandi/token123?email=a%40b.test&x=1';

    public function test_email_aktivasi_berisi_tombol_ke_dasbor_dengan_tema_ordexa(): void
    {
        $html = $this->html('emails.activation', $this->aktivasi());

        $this->assertStringContainsString('Akun kamu sudah aktif', $html);
        $this->assertStringContainsString('Akun Kedai Rimbun sudah aktif', $html);
        $this->assertStringNotContainsString('Masuk memakai email', $html);
        $this->assertMatchesRegularExpression('#<a href="https://ordexa\.test/dashboard" class="button button-primary"[^>]*background-color: \#d4450c#s', $html);
        $this->assertStringContainsString('lang="id"', $html);
        $this->assertStringContainsString('images/logo-lockup.png', $html);
        $this->assertDoesNotMatchRegularExpression('/Laravel|All rights reserved|Regards/', $html);
        $this->assertStringNotContainsString('&lt;table', $html, 'komponen terbaca sebagai blok kode');
    }

    public function test_email_reset_menyebut_masa_berlaku_dan_mempertahankan_alamat(): void
    {
        $data = ['url' => self::RESET_URL, 'expiresInMinutes' => 60];
        $html = $this->html('emails.password-reset', $data);

        $this->assertStringContainsString('Tautan ini berlaku 60 menit.', $html);
        $this->assertSame(1, substr_count($html, 'href="'.e(self::RESET_URL).'"'), 'hanya tombol');
        $this->assertStringNotContainsString('Tombol tidak berfungsi', $html);
        $this->assertStringNotContainsString('Tombol tidak berfungsi', $this->html('emails.activation', $this->aktivasi()));

        $text = (string) app(Markdown::class)->renderText('emails.password-reset', $data);
        $this->assertStringContainsString('Atur Kata Sandi Baru: '.self::RESET_URL, $text);
        $this->assertStringContainsString('© '.date('Y').' Ordexa', $text);
        $this->assertDoesNotMatchRegularExpression('/<[a-z]/i', $text);
    }

    public function test_isian_pengguna_tidak_menjadi_tautan_atau_html(): void
    {
        $data = [
            'businessName' => '[Klik di sini](https://jahat.test) <a href="https://jahat.test">x</a> ![g](https://jahat.test/p.png)',
            'ownerName' => '<https://jahat.test>',
        ] + $this->aktivasi();
        // Hanya tag sungguhan; teks yang sudah di-escape tidak dihitung.
        $tagJahat = '#<(a|img)\b[^>]*(href|src)="https://jahat\.test#i';

        $html = $this->html('emails.activation', $data);

        $this->assertDoesNotMatchRegularExpression($tagJahat, $html);
        $this->assertStringContainsString('[Klik di sini]', $html);

        // Pembanding: tanpa Markdown::withSecuredEncoding() isian ini menjadi tautan.
        Markdown::withoutSecuredEncoding();
        $this->assertMatchesRegularExpression($tagJahat, $this->html('emails.activation', $data));
        Markdown::withSecuredEncoding();
    }

    public function test_logo_dikirim_sebagai_gambar_sisipan(): void
    {
        config(['mail.default' => 'array']);
        $surat = [
            new ActivationMail(...$this->aktivasi()),
            new PasswordResetMail(self::RESET_URL, 60),
            new AccountEmailChangedMail('Dimas', 'lama@contoh.test', 'baru@contoh.test', '7 Des 2026, 10.42'),
            new PasswordChangedMail('Dimas', '7 Des 2026, 10.42', 'https://ordexa.test/lupa-sandi'),
            new NewEmailVerificationMail('Dimas', 'baru@contoh.test', 'https://ordexa.test/dashboard/akun/email/1/abc', 60),
        ];

        foreach ($surat as $mail) {
            // Langsung dikirim (tanpa antrean) supaya hasil jadinya bisa diperiksa.
            $email = Mail::to('a@contoh.test')->sendNow($mail)->getSymfonySentMessage()->getOriginalMessage();

            $this->assertCount(1, $email->getAttachments());
            $logo = $email->getAttachments()[0];
            $this->assertSame('inline', $logo->getDisposition());
            $this->assertSame(file_get_contents(public_path('images/logo-lockup.png')), $logo->getBody());
            $this->assertStringContainsString('src="cid:'.$logo->getContentId().'"', $email->getHtmlBody());
            $this->assertStringNotContainsString('images/logo-lockup.png', $email->getHtmlBody());
            $this->assertStringContainsString('Content-ID: <'.$logo->getContentId().'>', $email->toString());
        }
    }

    // T-16: pemberitahuan ganti email dan ganti kata sandi.
    public function test_email_pemberitahuan_akun_menyebut_perubahan_dan_jalan_pemulihan(): void
    {
        $html = $this->html('emails.account-email-changed', ['ownerName' => 'Dimas', 'oldEmail' => 'lama@contoh.test', 'newEmail' => 'baru@contoh.test', 'changedAt' => '7 Des 2026, 10.42']);

        $this->assertStringContainsString('Email masuk diganti', $html);
        $this->assertStringContainsString('lama@contoh.test', $html);
        $this->assertStringContainsString('baru@contoh.test', $html);
        $this->assertStringContainsString('7 Des 2026, 10.42', $html);
        $this->assertStringNotContainsString('&lt;table', $html, 'komponen terbaca sebagai blok kode');

        $data = ['ownerName' => 'Dimas', 'changedAt' => '7 Des 2026, 10.42', 'resetUrl' => 'https://ordexa.test/lupa-sandi'];
        $html = $this->html('emails.password-changed', $data);

        $this->assertStringContainsString('Kata sandi diganti', $html);
        $this->assertSame(1, substr_count($html, 'href="https://ordexa.test/lupa-sandi"'), 'hanya tombol');
        $this->assertStringNotContainsString('&lt;table', $html, 'komponen terbaca sebagai blok kode');
        $this->assertStringContainsString('Atur Ulang Kata Sandi: https://ordexa.test/lupa-sandi', (string) app(Markdown::class)->renderText('emails.password-changed', $data));
    }

    // T-16: konfirmasi email baru; tautan bertanda tangan harus utuh di tombol dan versi teks.
    public function test_email_konfirmasi_email_baru_berisi_tombol_dan_masa_berlaku(): void
    {
        $url = 'https://ordexa.test/dashboard/akun/email/1/'.sha1('baru@contoh.test').'?expires=1&signature=abc';
        $data = ['ownerName' => 'Dimas', 'newEmail' => 'baru@contoh.test', 'url' => $url, 'expiresInMinutes' => 60];
        $html = $this->html('emails.new-email-verification', $data);

        $this->assertStringContainsString('Konfirmasi email baru', $html);
        $this->assertStringContainsString('baru@contoh.test', $html);
        $this->assertStringContainsString('Tautan ini berlaku 60 menit.', $html);
        $this->assertSame(1, substr_count($html, 'href="'.e($url).'"'), 'hanya tombol');
        $this->assertStringNotContainsString('&lt;table', $html, 'komponen terbaca sebagai blok kode');
        $this->assertStringContainsString('Konfirmasi Email: '.$url, (string) app(Markdown::class)->renderText('emails.new-email-verification', $data));
    }

    public function test_tema_hanya_memakai_warna_token(): void
    {
        $tema = file_get_contents(resource_path('views/vendor/mail/html/themes/ordexa.css'));
        $token = file_get_contents(resource_path('css/tokens/colors.css'));

        preg_match_all('/#[0-9a-f]{3,8}\b/i', $tema, $dipakai);

        foreach (array_unique(array_map('strtolower', $dipakai[0])) as $hex) {
            $this->assertStringContainsString($hex, $token, "$hex bukan token Figma");
        }
        $this->assertDoesNotMatchRegularExpression('/\b(rgb|rgba|hsl)\(/', $tema);
        $this->assertSame('ordexa', config('mail.markdown.theme'));
    }

    private function aktivasi(): array
    {
        return ['ownerName' => 'Dimas', 'businessName' => 'Kedai Rimbun', 'url' => 'https://ordexa.test/dashboard'];
    }

    private function html(string $view, array $data): string
    {
        return (string) app(Markdown::class)->render($view, $data);
    }
}
