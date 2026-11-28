<?php

namespace Tests\Feature\Backend;

use App\Enums\TenantStatus;
use App\Mail\PasswordResetMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Backend 1.4: P-05 Lupa Kata Sandi dan P-07 Atur Kata Sandi Baru. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.url' => 'https://ordexa.test']);
    }

    public function test_email_terdaftar_diantrekan_dengan_tautan_dari_app_url(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'a@contoh.test']);

        // Header Host palsu tidak boleh masuk ke tautan.
        $this->post('http://jahat.test/lupa-sandi', ['email' => $user->email])->assertSessionHas('reset_email', $user->email);

        Mail::assertQueued(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user): bool {
            $this->assertStringStartsWith('https://ordexa.test/reset-sandi/', $mail->url);
            $this->assertStringContainsString('email=a%40contoh.test', $mail->url);
            $this->assertSame(60, $mail->expiresInMinutes);
            $mail->assertSeeInHtml('Tautan ini berlaku 60 menit.');

            return $mail->hasTo($user->email);
        });
    }

    public function test_email_tidak_terdaftar_diberi_tahu_lewat_alert(): void
    {
        Mail::fake();

        $this->followingRedirects()->post('/lupa-sandi', ['email' => 'tidak-ada@contoh.test'])
            ->assertSee('Email tidak ditemukan')
            ->assertSee('Pastikan kamu memakai email yang terdaftar di akun Ordexa.')
            // Isian dipertahankan supaya tinggal diperbaiki.
            ->assertSee('value="tidak-ada@contoh.test"', false)
            ->assertSee('Kirim Tautan Reset')
            ->assertDontSee('Cek email kamu');

        Mail::assertNothingQueued();
    }

    public function test_meminta_lagi_sebelum_satu_menit_ditunda(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->post('/lupa-sandi', ['email' => $user->email])->assertSessionHas('reset_email', $user->email);

        $this->followingRedirects()->post('/lupa-sandi', ['email' => $user->email])
            ->assertSee('Tautan sudah dikirim')->assertSee('Coba lagi dalam 1 menit.')->assertDontSee('Email tidak ditemukan');
        Mail::assertQueuedCount(1);

        $this->travel(61)->seconds();
        $this->post('/lupa-sandi', ['email' => $user->email])->assertSessionHas('reset_email', $user->email);
        Mail::assertQueuedCount(2);
    }

    public function test_permintaan_dibatasi_per_ip(): void
    {
        Mail::fake();
        foreach (range(1, 5) as $i) {
            $this->post('/lupa-sandi', ['email' => "x{$i}@contoh.test"]);
        }

        $this->post('/lupa-sandi', ['email' => 'x6@contoh.test'])->assertSessionHasErrors('email');
    }

    public function test_isi_antrean_dienkripsi(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->create();

        $this->post('/lupa-sandi', ['email' => $user->email]);

        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString('reset-sandi', $payload);
        $this->assertStringNotContainsString($user->email, $payload);
    }

    public function test_tautan_sah_menampilkan_form_dan_yang_lain_tidak_berlaku(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get($this->tautan($token, $user->email))->assertOk()->assertSee('Atur kata sandi baru')->assertSee('name="password"', false);

        foreach ([$this->tautan('salah', $user->email), $this->tautan($token, 'lain@contoh.test'), "/reset-sandi/{$token}"] as $url) {
            $this->get($url)->assertOk()->assertSee('Tautan tidak berlaku')->assertDontSee('name="password"', false);
        }
    }

    public function test_tautan_kedaluwarsa_setelah_60_menit(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->travel(61)->minutes();

        $this->get($this->tautan($token, $user->email))->assertSee('Tautan tidak berlaku');
        $this->simpan($token, $user->email, 'sandibaru123')->assertSessionMissing('reset_done');
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'password']));
    }

    public function test_menyimpan_sandi_baru_sekali_pakai_dan_mengakhiri_sesi_lain(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $token = Password::createToken($user);
        DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $user->id_pengguna, 'payload' => '', 'last_activity' => time()]);

        $this->simpan($token, $user->email, 'sandibaru123')->assertSessionHas('reset_done');

        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'sandibaru123']));
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'password']));
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);

        // Token yang sama tidak bisa dipakai lagi.
        $this->simpan($token, $user->email, 'sandilain456')->assertSessionMissing('reset_done');
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'sandibaru123']));
    }

    public function test_halaman_berhasil_tampil_setelah_disimpan(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->followingRedirects()->simpan($token, $user->email, 'sandibaru123')->assertSee('Kata sandi diperbarui');
    }

    public function test_sandi_pendek_atau_tidak_sama_ditolak(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->simpan($token, $user->email, 'pendek')->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);
        $this->simpan($token, $user->email, 'sandibaru123', 'beda12345')->assertSessionHasErrors(['password' => 'Ulangi kata sandi belum sama.']);
        $this->assertTrue(Password::tokenExists($user, $token));
    }

    public function test_reset_sandi_tidak_membuka_akses_tenant_yang_ditangguhkan(): void
    {
        $user = User::factory()->for(Tenant::factory()->state(['status' => TenantStatus::Ditangguhkan]))->create();
        $token = Password::createToken($user);

        $this->simpan($token, $user->email, 'sandibaru123')->assertSessionHas('reset_done');
        $this->assertGuest();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'sandibaru123'])->assertSessionHasErrors('auth');
    }

    private function tautan(string $token, string $email): string
    {
        return "/reset-sandi/{$token}?email=".urlencode($email);
    }

    private function simpan(string $token, string $email, string $sandi, ?string $ulang = null): TestResponse
    {
        return $this->post('/reset-sandi', ['token' => $token, 'email' => $email, 'password' => $sandi, 'password_confirmation' => $ulang ?? $sandi]);
    }
}
