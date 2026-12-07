<?php

namespace Tests\Feature\Backend;

use App\Mail\AccountEmailChangedMail;
use App\Mail\NewEmailVerificationMail;
use App\Mail\PasswordChangedMail;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

/** T-16 Akun Saya: ubah nama, ganti email dengan kata sandi dan konfirmasi tautan, ganti kata sandi, dan batas aksesnya. */
class AccountTest extends BillingTestCase
{
    // Kata sandi Owner hasil BillingTestCase::daftar().
    private const SANDI = 'sandirahasia';

    // Kirim kartu Data diri.
    private function simpanData(User $owner, array $isian): TestResponse
    {
        return $this->actingAs($owner)->from('/dashboard/akun')->put('/dashboard/akun', $isian);
    }

    // Kirim kartu Kata sandi.
    private function gantiSandi(User $owner, string $lama, string $baru, ?string $ulang = null): TestResponse
    {
        return $this->actingAs($owner)->from('/dashboard/akun')->put('/dashboard/akun/sandi', [
            'sandi_lama' => $lama, 'sandi_baru' => $baru, 'sandi_baru_confirmation' => $ulang ?? $baru,
        ]);
    }

    public function test_halaman_menampilkan_data_dan_menu_akun_saya_aktif(): void
    {
        $owner = $this->ownerAktif();

        $html = $this->actingAs($owner)->get('/dashboard/akun')
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('value="Dimas Prasetyo"', false)
            ->assertSee('value="dimas@contoh.test"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Ganti email masuk?')
            ->assertSee('Setelah diganti, perangkat lain yang memakai akun ini otomatis keluar.')
            ->getContent();

        // Halaman hanya memanggil komponen: tanpa style tertanam dan tanpa sisa Blade.
        $this->assertDoesNotMatchRegularExpression('/<[a-z][^>]*\sstyle=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<x-|@(if|foreach|php|endif|js|unless)\b|\{\{/', $html);

        // Menu Akun Saya juga tampil di halaman Owner lain, tanpa sorotan.
        $this->get('/dashboard/profil')->assertOk()->assertSee('Akun Saya')->assertSee(url('/dashboard/akun'), false);
    }

    public function test_ganti_nama_saja_tidak_meminta_kata_sandi_dan_tidak_mengirim_email(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();

        $this->simpanData($owner, ['nama' => '  Dimas P. ', 'email' => 'dimas@contoh.test'])
            ->assertRedirect('/dashboard/akun')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', 'Data akun berhasil disimpan');

        $this->assertSame('Dimas P.', $owner->fresh()->nama);
        Mail::assertNothingQueued();

        // Nama baru langsung tampil di top bar.
        $this->get('/dashboard/akun')->assertSee('Dimas P.');
    }

    public function test_beda_huruf_besar_saja_tidak_dianggap_ganti_email(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();

        $this->simpanData($owner, ['nama' => 'Dimas Prasetyo', 'email' => ' DIMAS@Contoh.TEST '])->assertSessionHasNoErrors();

        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);
        Mail::assertNothingQueued();
    }

    public function test_ganti_email_wajib_kata_sandi_yang_benar(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();
        $isian = ['nama' => 'Dimas Prasetyo', 'email' => 'dimas.baru@contoh.test'];

        $this->simpanData($owner, $isian)->assertSessionHasErrors(['sandi_saat_ini' => 'Isi kata sandi saat ini untuk mengganti email.']);
        $this->simpanData($owner, $isian + ['sandi_saat_ini' => 'salah-sekali'])->assertSessionHasErrors(['sandi_saat_ini' => 'Kata sandi saat ini salah.']);

        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);
        Mail::assertNothingQueued();
    }

    // Minta ganti email dengan kata sandi yang benar, lalu ambil tautan konfirmasi dari email yang diantrekan.
    private function mintaGantiEmail(User $owner, string $emailBaru): string
    {
        $this->simpanData($owner, ['nama' => $owner->nama, 'email' => $emailBaru, 'sandi_saat_ini' => self::SANDI])->assertSessionHasNoErrors();

        $url = null;
        Mail::assertQueued(NewEmailVerificationMail::class, function (NewEmailVerificationMail $mail) use (&$url): bool {
            $url = $mail->url;

            return true;
        });

        return (string) $url;
    }

    public function test_ganti_email_menunggu_konfirmasi_dan_email_lama_tetap_dipakai(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();

        $this->simpanData($owner, ['nama' => 'Dimas Prasetyo', 'email' => 'Dimas.Baru@Contoh.test', 'sandi_saat_ini' => self::SANDI])
            ->assertRedirect('/dashboard/akun')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', 'Tautan konfirmasi dikirim ke email baru');

        $segar = $owner->fresh();
        $this->assertSame('dimas@contoh.test', $segar->email);
        $this->assertSame('dimas.baru@contoh.test', $segar->email_tertunda);

        // Tautan hanya ke email baru, memakai APP_URL, dan email lama belum diberi tahu.
        Mail::assertQueued(NewEmailVerificationMail::class, function (NewEmailVerificationMail $mail): bool {
            $this->assertStringStartsWith(rtrim((string) config('app.url'), '/').'/dashboard/akun/email/', $mail->url);
            $this->assertStringContainsString('signature=', $mail->url);
            $mail->assertSeeInHtml('dimas.baru@contoh.test');
            $mail->assertSeeInHtml('Tautan ini berlaku 60 menit.');

            return $mail->hasTo('dimas.baru@contoh.test') && ! $mail->hasTo('dimas@contoh.test');
        });
        Mail::assertNotQueued(AccountEmailChangedMail::class);

        // Masuk masih memakai email lama, dan halaman menampilkan kotak menunggu konfirmasi.
        $this->assertTrue(Auth::validate(['email' => 'dimas@contoh.test', 'password' => self::SANDI]));
        $this->assertFalse(Auth::validate(['email' => 'dimas.baru@contoh.test', 'password' => self::SANDI]));
        $this->get('/dashboard/akun')->assertSee('Email baru menunggu konfirmasi')->assertSee('dimas.baru@contoh.test')
            ->assertSee('value="dimas@contoh.test"', false)->assertSee('Kirim Ulang')->assertSee('Batalkan');
    }

    public function test_tautan_konfirmasi_mengganti_email_memberi_tahu_email_lama_dan_menghapus_tautan_reset(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();
        $url = $this->mintaGantiEmail($owner, 'dimas.baru@contoh.test');
        Password::createToken($owner);

        $this->actingAs($owner)->get($url)
            ->assertRedirect('/dashboard/akun')
            ->assertSessionHas('toast.message', 'Email masuk berhasil diganti');

        $segar = $owner->fresh();
        $this->assertSame('dimas.baru@contoh.test', $segar->email);
        $this->assertNull($segar->email_tertunda);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'dimas@contoh.test']);

        Mail::assertQueued(AccountEmailChangedMail::class, function (AccountEmailChangedMail $mail): bool {
            $mail->assertSeeInHtml('dimas@contoh.test');
            $mail->assertSeeInHtml('dimas.baru@contoh.test');

            return $mail->hasTo('dimas@contoh.test') && ! $mail->hasTo('dimas.baru@contoh.test');
        });

        // Sesi tetap masuk; berikutnya masuk memakai email baru, dan tautan yang sama tidak bisa dipakai lagi.
        $this->assertAuthenticatedAs($owner);
        $this->assertTrue(Auth::validate(['email' => 'dimas.baru@contoh.test', 'password' => self::SANDI]));
        $this->assertFalse(Auth::validate(['email' => 'dimas@contoh.test', 'password' => self::SANDI]));
        $this->get($url)->assertSessionHas('toast.message', 'Tautan konfirmasi tidak berlaku');
        $this->get('/dashboard/akun')->assertDontSee('Email baru menunggu konfirmasi');
    }

    public function test_tautan_konfirmasi_hanya_berlaku_untuk_pemiliknya_selama_60_menit(): void
    {
        $owner = $this->ownerAktif();
        $lain = $this->ownerAktif(email: 'sari@contoh.test');
        Mail::fake();
        $url = $this->mintaGantiEmail($owner, 'dimas.baru@contoh.test');
        $tidakBerlaku = 'Tautan konfirmasi tidak berlaku. Kirim ulang dari halaman ini';

        // Tamu diminta masuk dulu; setelah masuk tautan dibuka lagi.
        auth()->logout();
        $this->get($url)->assertRedirect('/masuk');
        $this->assertSame($url, session('url.intended'));

        // Owner lain yang sedang masuk tidak bisa memakai tautan ini.
        $this->actingAs($lain)->get($url)->assertSessionHas('toast.message', 'Tautan konfirmasi tidak berlaku');
        $this->assertSame('sari@contoh.test', $lain->fresh()->email);

        // Tanda tangan yang diubah ditolak.
        $this->actingAs($owner)->get(str_replace('signature=', 'signature=0', $url))->assertSessionHas('toast.message', $tidakBerlaku);

        // Lewat 60 menit tautan kedaluwarsa.
        $this->travel(61)->minutes();
        $this->get($url)->assertSessionHas('toast.message', $tidakBerlaku);
        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);
    }

    public function test_tautan_lama_tidak_berlaku_setelah_dibatalkan_atau_diganti_permintaan_baru(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();
        $urlPertama = $this->mintaGantiEmail($owner, 'pertama@contoh.test');

        // Permintaan baru menggantikan yang lama.
        $this->travel(61)->seconds();
        Mail::fake();
        $urlKedua = $this->mintaGantiEmail($owner, 'kedua@contoh.test');
        $this->get($urlPertama)->assertSessionHas('toast.message', 'Tautan konfirmasi tidak berlaku. Kirim ulang dari halaman ini');
        $this->assertSame('kedua@contoh.test', $owner->fresh()->email_tertunda);

        // Setelah dibatalkan, tautan terakhir pun tidak berlaku.
        $this->delete('/dashboard/akun/email')->assertRedirect('/dashboard/akun')->assertSessionHas('toast.message', 'Penggantian email dibatalkan');
        $this->assertNull($owner->fresh()->email_tertunda);
        $this->get($urlKedua)->assertSessionHas('toast.message', 'Tautan konfirmasi tidak berlaku');
        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);
    }

    public function test_kirim_ulang_tautan_dibatasi_sekali_per_menit(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();
        $this->mintaGantiEmail($owner, 'dimas.baru@contoh.test');

        // Baru saja dikirim, jadi kirim ulang ditahan dulu.
        Mail::fake();
        $this->post('/dashboard/akun/email/kirim-ulang')->assertRedirect('/dashboard/akun');
        $this->assertStringStartsWith('Tunggu ', session('toast.message'));
        Mail::assertNothingQueued();

        $this->travel(61)->seconds();
        $this->post('/dashboard/akun/email/kirim-ulang')->assertSessionHas('toast.message', 'Tautan konfirmasi dikirim ulang');
        Mail::assertQueued(NewEmailVerificationMail::class, fn (NewEmailVerificationMail $mail): bool => $mail->hasTo('dimas.baru@contoh.test'));

        // Tanpa email yang menunggu, kirim ulang tidak mengirim apa pun.
        $this->delete('/dashboard/akun/email');
        Mail::fake();
        $this->travel(61)->seconds();
        $this->post('/dashboard/akun/email/kirim-ulang')->assertRedirect('/dashboard/akun');
        Mail::assertNothingQueued();
    }

    public function test_email_yang_keburu_dipakai_akun_lain_saat_konfirmasi_ditolak(): void
    {
        $owner = $this->ownerAktif();
        Mail::fake();
        $url = $this->mintaGantiEmail($owner, 'rebutan@contoh.test');
        User::factory()->superAdmin()->create(['email' => 'rebutan@contoh.test']);

        $this->get($url)->assertRedirect('/dashboard/akun')->assertSessionHas('toast.message', 'Email ini sudah dipakai akun lain. Pakai email lain');

        $segar = $owner->fresh();
        $this->assertSame('dimas@contoh.test', $segar->email);
        $this->assertNull($segar->email_tertunda);
        Mail::assertNotQueued(AccountEmailChangedMail::class);
    }

    public function test_email_yang_dipakai_akun_lain_ditolak(): void
    {
        $owner = $this->ownerAktif();
        User::factory()->superAdmin()->create(['email' => 'admin@contoh.test']);

        $this->simpanData($owner, ['nama' => 'Dimas Prasetyo', 'email' => 'ADMIN@contoh.test', 'sandi_saat_ini' => self::SANDI])
            ->assertSessionHasErrors(['email' => 'Email ini sudah dipakai akun lain. Pakai email lain.']);
        $this->simpanData($owner, ['nama' => '', 'email' => 'bukan-email'])->assertSessionHasErrors(['nama', 'email']);
        $this->simpanData($owner, ['nama' => str_repeat('a', 151), 'email' => 'dimas@contoh.test'])->assertSessionHasErrors('nama');

        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);
    }

    public function test_ganti_kata_sandi_mengakhiri_sesi_lain_dan_sesi_ini_tetap_masuk(): void
    {
        config(['session.driver' => 'database']);
        $owner = $this->ownerAktif();
        Mail::fake();
        $tokenLama = $owner->remember_token;
        Password::createToken($owner);
        DB::table('sessions')->insert(['id' => 'sesi-perangkat-lain', 'user_id' => $owner->id_pengguna, 'payload' => '', 'last_activity' => time()]);
        DB::table('sessions')->insert(['id' => 'sesi-orang-lain', 'user_id' => null, 'payload' => '', 'last_activity' => time()]);

        $this->gantiSandi($owner, self::SANDI, 'sandibaru123')
            ->assertRedirect('/dashboard/akun')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', 'Kata sandi berhasil diganti');

        $this->assertTrue(Auth::validate(['email' => 'dimas@contoh.test', 'password' => 'sandibaru123']));
        $this->assertFalse(Auth::validate(['email' => 'dimas@contoh.test', 'password' => self::SANDI]));
        $this->assertNotSame($tokenLama, $owner->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-perangkat-lain']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'dimas@contoh.test']);

        Mail::assertQueued(PasswordChangedMail::class, function (PasswordChangedMail $mail): bool {
            $this->assertSame(rtrim((string) config('app.url'), '/').'/lupa-sandi', $mail->resetUrl);
            $mail->assertSeeInHtml('Perangkat lain yang memakai akun ini sudah dikeluarkan.');

            return $mail->hasTo('dimas@contoh.test');
        });

        $this->get('/dashboard/akun')->assertOk();
    }

    public function test_isian_kata_sandi_divalidasi_dan_galat_di_isian_yang_tepat(): void
    {
        $owner = $this->ownerAktif();

        $this->gantiSandi($owner, 'salah-sekali', 'sandibaru123')->assertSessionHasErrors(['sandi_lama' => 'Kata sandi saat ini salah.']);
        $this->gantiSandi($owner, self::SANDI, 'pendek')->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru minimal 8 karakter.']);
        $this->gantiSandi($owner, self::SANDI, 'sandibaru123', 'sandibaru124')
            ->assertSessionHasErrors(['sandi_baru_confirmation' => 'Ulangi kata sandi baru belum sama.'])
            ->assertSessionDoesntHaveErrors('sandi_baru');
        $this->gantiSandi($owner, self::SANDI, self::SANDI)->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
        $this->gantiSandi($owner, '', '', '')->assertSessionHasErrors(['sandi_lama', 'sandi_baru', 'sandi_baru_confirmation']);

        $this->assertTrue(Auth::validate(['email' => 'dimas@contoh.test', 'password' => self::SANDI]));
    }

    public function test_kata_sandi_tidak_ikut_tersimpan_di_sesi_saat_galat(): void
    {
        $owner = $this->ownerAktif();

        $this->gantiSandi($owner, 'rahasia-lama-salah', 'rahasia-baru-123');
        $this->assertNull(session('_old_input.sandi_lama'));
        $this->assertNull(session('_old_input.sandi_baru'));
        $this->assertNull(session('_old_input.sandi_baru_confirmation'));

        $this->simpanData($owner, ['nama' => 'Dimas', 'email' => 'lain@contoh.test', 'sandi_saat_ini' => 'rahasia-lama-salah']);
        $this->assertSame('lain@contoh.test', session('_old_input.email'));
        $this->assertNull(session('_old_input.sandi_saat_ini'));

        // Isian email yang gagal tetap tampil, dan isian kata sandi langsung terlihat.
        $this->get('/dashboard/akun')->assertSee('value="lain@contoh.test"', false)->assertSee('Kata sandi saat ini salah.');
    }

    public function test_salah_kata_sandi_dibatasi_lima_kali_per_menit(): void
    {
        $owner = $this->ownerAktif();

        foreach (range(1, 5) as $i) {
            $this->gantiSandi($owner, "salah-{$i}", 'sandibaru123')->assertSessionHasErrors(['sandi_lama' => 'Kata sandi saat ini salah.']);
        }

        // Batas berlaku juga untuk ganti email, dan kata sandi yang benar pun ditahan dulu.
        $this->simpanData($owner, ['nama' => 'Dimas', 'email' => 'baru@contoh.test', 'sandi_saat_ini' => self::SANDI]);
        $this->assertStringStartsWith('Terlalu banyak percobaan. Coba lagi dalam', session('errors')->first('sandi_saat_ini'));
        $this->assertSame('dimas@contoh.test', $owner->fresh()->email);

        $this->travel(61)->seconds();
        $this->gantiSandi($owner, self::SANDI, 'sandibaru123')->assertSessionHasNoErrors();
    }

    public function test_akun_lain_dan_peran_tidak_bisa_diubah_lewat_isian(): void
    {
        $satu = $this->ownerAktif();
        $dua = $this->ownerAktif(email: 'sari@contoh.test');

        $this->simpanData($dua, ['nama' => 'Sari', 'email' => 'sari@contoh.test', 'id_pengguna' => $satu->id_pengguna, 'peran' => 'super_admin', 'id_tenant' => $satu->id_tenant])
            ->assertSessionHasNoErrors();

        $this->assertSame('Dimas Prasetyo', $satu->fresh()->nama);
        $this->assertSame('Sari', $dua->fresh()->nama);
        $this->assertTrue($dua->fresh()->isOwner());
        $this->assertNotSame($satu->id_tenant, $dua->fresh()->id_tenant);
    }

    public function test_tamu_dan_super_admin_tidak_bisa_membuka(): void
    {
        $this->get('/dashboard/akun')->assertRedirect('/masuk');
        $this->put('/dashboard/akun/sandi', [])->assertRedirect('/masuk');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/dashboard/akun')->assertForbidden();
        $this->put('/dashboard/akun', ['nama' => 'X', 'email' => 'x@contoh.test'])->assertForbidden();

        // Sidebar Super Admin tidak memuat Akun Saya.
        $this->get('/admin')->assertDontSee('Akun Saya');
    }
}
