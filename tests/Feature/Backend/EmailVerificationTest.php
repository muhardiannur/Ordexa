<?php

namespace Tests\Feature\Backend;

use App\Enums\TenantStatus;
use App\Mail\RegistrationCodeMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** P-02: kode 6 angka untuk membuktikan email sebelum memilih paket. */
class EmailVerificationTest extends BillingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    // Daftar tanpa jalan pintas verifikasi, lalu buka P-02 supaya kodenya terkirim.
    private function daftarSampaiModal(string $email = 'dimas@contoh.test'): string
    {
        $this->daftar(['email' => $email], verifikasi: false);
        $this->get('/daftar')->assertOk()->assertSee('Cek email kamu');

        return Mail::sent(RegistrationCodeMail::class)->last()->code;
    }

    private function salah(string $kode): string
    {
        return $kode === '000000' ? '111111' : '000000';
    }

    public function test_paket_terkunci_sampai_email_terverifikasi(): void
    {
        $this->daftar(verifikasi: false);

        $this->get('/daftar/paket')->assertRedirect(route('register.account'));
        $this->post('/daftar/paket', ['id_paket' => 'coba'])->assertRedirect(route('register.account'));
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket])->assertRedirect(route('register.account'));

        $this->assertSame(TenantStatus::MenungguPembayaran, Tenant::query()->sole()->status);
        $this->assertNull(User::query()->sole()->email_terverifikasi_pada);
    }

    public function test_kode_benar_membuka_pilih_paket(): void
    {
        $kode = $this->daftarSampaiModal();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        Mail::assertSent(RegistrationCodeMail::class, fn (RegistrationCodeMail $mail): bool => $mail->hasTo('dimas@contoh.test'));

        $this->post('/daftar/verifikasi', ['kode' => $kode])->assertRedirect(route('register.plan'));

        $this->assertNotNull(User::query()->sole()->email_terverifikasi_pada);
        $this->get('/daftar/paket')->assertOk()->assertSee('Pilih paket langganan');
        $this->get('/daftar')->assertOk()->assertDontSee('Cek email kamu');
    }

    public function test_membuka_ulang_halaman_tidak_mengirim_kode_lagi(): void
    {
        $this->daftarSampaiModal();
        $this->get('/daftar')->assertOk();
        $this->daftar(verifikasi: false);
        $this->get('/daftar')->assertOk();

        Mail::assertSent(RegistrationCodeMail::class, 1);
    }

    public function test_salah_lima_kali_mematikan_kode_sampai_kirim_ulang(): void
    {
        $kode = $this->daftarSampaiModal();

        foreach ([4, 3, 2, 1] as $sisa) {
            $this->post('/daftar/verifikasi', ['kode' => $this->salah($kode)])
                ->assertSessionHasErrors(['kode' => "Kode salah. Sisa {$sisa} percobaan."]);
        }
        $this->post('/daftar/verifikasi', ['kode' => $this->salah($kode)])
            ->assertSessionHasErrors(['kode' => 'Terlalu banyak percobaan. Tekan Kirim ulang untuk kode baru.']);

        // Kode yang benar pun sudah tidak diterima.
        $this->post('/daftar/verifikasi', ['kode' => $kode])->assertSessionHasErrors('kode');
        $this->assertNull(User::query()->sole()->email_terverifikasi_pada);

        $this->travel(61)->seconds();
        $this->post('/daftar/verifikasi/kirim-ulang')->assertSessionHas('kode_info');
        $baru = Mail::sent(RegistrationCodeMail::class)->last()->code;
        $this->post('/daftar/verifikasi', ['kode' => $baru])->assertRedirect(route('register.plan'));
    }

    public function test_kode_kedaluwarsa_setelah_sepuluh_menit(): void
    {
        $kode = $this->daftarSampaiModal();
        $this->travel(11)->minutes();

        $this->post('/daftar/verifikasi', ['kode' => $kode])
            ->assertSessionHasErrors(['kode' => 'Kode sudah kedaluwarsa. Tekan Kirim ulang untuk kode baru.']);
        $this->get('/daftar')->assertOk();

        Mail::assertSent(RegistrationCodeMail::class, 1);
    }

    public function test_kirim_ulang_diberi_jeda_dan_batas_per_jam(): void
    {
        $this->daftarSampaiModal();

        $this->post('/daftar/verifikasi/kirim-ulang')->assertSessionHasErrors(['kode' => 'Tunggu sebentar sebelum meminta kode baru.']);
        Mail::assertSent(RegistrationCodeMail::class, 1);

        foreach (range(2, 5) as $ke) {
            $this->travel(61)->seconds();
            $this->post('/daftar/verifikasi/kirim-ulang')->assertSessionHasNoErrors();
        }
        $this->travel(61)->seconds();
        $this->post('/daftar/verifikasi/kirim-ulang')
            ->assertSessionHasErrors(['kode' => 'Terlalu sering meminta kode. Coba lagi dalam satu jam.']);

        Mail::assertSent(RegistrationCodeMail::class, 5);
    }

    public function test_ganti_email_meminta_kode_baru_dan_kode_lama_tidak_berlaku(): void
    {
        $lama = $this->daftarSampaiModal();

        $this->daftar(['email' => 'baru@contoh.test'], verifikasi: false);
        $this->get('/daftar')->assertOk()->assertSee('baru@contoh.test');
        Mail::assertSent(RegistrationCodeMail::class, fn (RegistrationCodeMail $mail): bool => $mail->hasTo('baru@contoh.test'));

        $baru = Mail::sent(RegistrationCodeMail::class)->last()->code;
        if ($lama !== $baru) {
            $this->post('/daftar/verifikasi', ['kode' => $lama])->assertSessionHasErrors('kode');
        }
        $this->post('/daftar/verifikasi', ['kode' => $baru])->assertRedirect(route('register.plan'));
    }

    public function test_email_yang_diganti_setelah_terverifikasi_harus_dibuktikan_lagi(): void
    {
        $this->daftar();
        $this->daftar(['email' => 'lain@contoh.test'], verifikasi: false);

        $this->assertNull(User::query()->sole()->email_terverifikasi_pada);
        $this->get('/daftar/paket')->assertRedirect(route('register.account'));
    }

    public function test_galat_isian_form_tidak_tertutup_modal(): void
    {
        $this->daftarSampaiModal();

        $this->from('/daftar')->daftar(['email' => 'bukan-email'], verifikasi: false)->assertSessionHasErrors('email');
        $this->get('/daftar')->assertOk()->assertDontSee('Cek email kamu');
    }

    public function test_masuk_dengan_akun_belum_terverifikasi_diarahkan_ke_kode(): void
    {
        $this->daftar(verifikasi: false);
        $this->flushSession();

        $this->post('/masuk', ['email' => 'dimas@contoh.test', 'password' => 'sandirahasia'])->assertRedirect(route('register.plan'));
        $this->get('/daftar/paket')->assertRedirect(route('register.account'));
        $this->get('/daftar')->assertOk()->assertSee('Cek email kamu');
        $this->assertGuest();
    }

    public function test_tanpa_sesi_pendaftaran_tidak_bisa_memeriksa_kode(): void
    {
        $this->post('/daftar/verifikasi', ['kode' => '123456'])->assertRedirect(route('register.plan'));
        $this->post('/daftar/verifikasi/kirim-ulang')->assertRedirect(route('register.plan'));

        Mail::assertNothingSent();
    }

    public function test_email_kode_berisi_kode_dan_masa_berlaku(): void
    {
        $mail = new RegistrationCodeMail('Dimas', '482193', 10);

        $mail->assertSeeInHtml('482193');
        $mail->assertSeeInHtml('Kode berlaku 10 menit.');
        $mail->assertSeeInText('482193');
        $mail->assertHasSubject('Kode verifikasi Ordexa');
    }
}
