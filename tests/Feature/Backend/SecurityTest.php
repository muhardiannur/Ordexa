<?php

namespace Tests\Feature\Backend;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Pengamanan berkas rahasia dan pengaturan email (backend 1.1). */
class SecurityTest extends TestCase
{
    public function test_apache_menolak_akses_ke_folder_proyek_dan_hanya_membuka_public(): void
    {
        $this->assertMatchesRegularExpression('/^Require all denied$/m', file_get_contents(base_path('.htaccess')));
        $this->assertMatchesRegularExpression('/^Require all granted$/m', file_get_contents(public_path('.htaccess')));
        $this->assertDoesNotMatchRegularExpression('/^Require all denied$/m', file_get_contents(public_path('.htaccess')));
    }

    public function test_salinan_env_diabaikan_git(): void
    {
        $abaikan = preg_split('/\R/', file_get_contents(base_path('.gitignore')));

        foreach (['.env', '.env.*', '!.env.example'] as $pola) {
            $this->assertContains($pola, $abaikan);
        }
    }

    public function test_composer_setup_tidak_mengganti_kunci_yang_sudah_ada(): void
    {
        $setup = json_decode(file_get_contents(base_path('composer.json')), true)['scripts']['setup'];

        $this->assertNotContains('@php artisan key:generate', $setup);

        // Pola yang dipakai skrip benar-benar mengenali kunci yang ada dan yang kosong.
        $langkah = collect($setup)->first(fn (string $s) => str_contains($s, 'key:generate'));
        $this->assertSame(1, preg_match("/preg_match\('(.+?)', file_get_contents/", $langkah, $cocok));
        $this->assertSame(1, preg_match($cocok[1], "A=1\nAPP_KEY=base64:abc=\n"));
        $this->assertSame(0, preg_match($cocok[1], "APP_KEY=\nLAIN=1\n"));
        $this->assertStringNotContainsString('$', $langkah, 'variabel rusak di shell Linux');
    }

    public function test_uji_email_mengirim_ke_tujuan(): void
    {
        config(['mail.default' => 'array', 'mail.from.name' => 'Ordexa']);

        $this->artisan('ordexa:uji-email', ['tujuan' => 'a@contoh.test'])->assertSuccessful();

        $pesan = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $pesan);
        $this->assertStringContainsString('a@contoh.test', $pesan[0]->toString());
    }

    public function test_uji_email_menolak_alamat_salah_dan_menyamarkan_galat(): void
    {
        $this->artisan('ordexa:uji-email', ['tujuan' => 'bukan-email'])->assertExitCode(2);

        config([
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => 'u', 'mail.mailers.smtp.password' => 'SandiSmtpRahasia',
        ]);

        $this->artisan('ordexa:uji-email', ['tujuan' => 'a@contoh.test'])
            ->doesntExpectOutputToContain('SandiSmtpRahasia')
            ->assertFailed();
    }
}
