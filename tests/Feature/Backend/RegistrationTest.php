<?php

namespace Tests\Feature\Backend;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Mail\ActivationMail;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Midtrans\MidtransFake;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Backend 1.6: P-02 dan P-03 Registrasi. */
class RegistrationTest extends BillingTestCase
{
    public function test_p02_menyimpan_owner_dan_tenant_menunggu_pembayaran_tanpa_masuk(): void
    {
        $this->daftar(['email' => '  DIMAS@Contoh.test '])->assertRedirect(route('register.plan'));

        $tenant = Tenant::query()->sole();
        $owner = User::query()->sole();
        $this->assertSame(TenantStatus::MenungguPembayaran, $tenant->status);
        $this->assertSame('kedai-uji', $tenant->slug);
        $this->assertSame('dimas@contoh.test', $owner->email);
        $this->assertTrue($owner->isOwner());
        $this->assertSame($tenant->id_tenant, $owner->id_tenant);
        $this->assertTrue(Hash::check('sandirahasia', $owner->kata_sandi_hash));
        $this->assertGuest();
        $this->assertSame(0, Subscription::query()->withoutGlobalScopes()->count());
    }

    public function test_p02_empat_isian_dalam_satu_kelompok_tanpa_judul(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSeeInOrder(['name="nama_usaha"', 'name="nama"', 'name="email"', 'name="password"', 'name="setuju"'], false)
            ->assertSee('Email Usaha')
            ->assertDontSee('DATA USAHA')->assertDontSee('AKUN OWNER')->assertDontSee('<fieldset', false);
    }

    public function test_p02_menolak_isian_salah_dan_tidak_menyimpan_apa_pun(): void
    {
        User::factory()->superAdmin()->create(['email' => 'dimas@contoh.test']);

        $this->from('/daftar')->daftar(['nama_usaha' => '', 'password' => 'pendek', 'setuju' => null])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors([
                'nama_usaha' => 'Nama usaha wajib diisi.',
                'email' => 'Email ini sudah terdaftar. Masuk atau pakai email lain.',
                'password' => 'Kata sandi minimal 8 karakter.',
                'setuju' => 'Centang persetujuan untuk melanjutkan.',
            ]);

        $this->assertNull(session()->getOldInput('password'));
        $this->assertSame(0, Tenant::query()->count());
    }

    public function test_p02_input_tambahan_tidak_bisa_mengatur_peran_atau_status(): void
    {
        $this->daftar(['peran' => 'super-admin', 'status' => 'aktif', 'id_tenant' => 99, 'id_paket' => 1]);

        $this->assertTrue(User::query()->sole()->isOwner());
        $this->assertSame(TenantStatus::MenungguPembayaran, Tenant::query()->sole()->status);
        $this->assertNull(Tenant::query()->sole()->id_paket);
    }

    public function test_kembali_ke_p02_mengubah_akun_yang_sama(): void
    {
        $this->daftar();
        $this->get('/daftar')->assertOk()->assertSee('value="Kedai Uji"', false)->assertSee('value="dimas@contoh.test"', false)->assertDontSee('sandirahasia');

        $this->daftar(['nama_usaha' => 'Kedai Baru'])->assertRedirect(route('register.plan'));

        $this->assertSame(1, User::query()->count());
        $this->assertSame('kedai-baru', Tenant::query()->sole()->slug);
    }

    public function test_sesi_lain_tidak_bisa_memakai_email_yang_sudah_terdaftar(): void
    {
        $this->daftar();
        $this->flushSession();

        $this->daftar(['nama_usaha' => 'Penyusup'])->assertSessionHasErrors('email');
        $this->assertSame('Kedai Uji', Tenant::query()->sole()->nama_usaha);
    }

    public function test_slug_unik_dan_tidak_menabrak_alamat_aplikasi(): void
    {
        foreach (['Kopi' => 'kopi', 'kopi!' => 'kopi-2', 'Daftar' => 'daftar-2', 'Dashboard' => 'dashboard-2', '☕☕' => 'usaha'] as $nama => $slug) {
            $this->flushSession();
            $this->daftar(['nama_usaha' => $nama, 'email' => md5($nama).'@contoh.test'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('tenants', ['nama_usaha' => $nama, 'slug' => $slug]);
        }
    }

    public function test_p03_hanya_untuk_yang_sudah_mengisi_p02(): void
    {
        $this->get('/daftar/paket')->assertRedirect(route('register.account'));
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket])->assertRedirect(route('register.plan'));
        $this->assertSame(0, Payment::query()->withoutGlobalScope('tenant')->count());
    }

    public function test_p03_menampilkan_paket_aktif_saja(): void
    {
        $this->paket('Pro')->update(['status_paket' => 'nonaktif']);
        $this->daftar();

        $this->get('/daftar/paket')->assertOk()
            ->assertSee('20 menu · 8 meja · integrasi POS')
            ->assertSee('Rp149.000')->assertDontSee('Rp299.000')->assertDontSee('Bayar Langganan');

        $this->post('/daftar/paket', ['id_paket' => $this->paket('Pro')->id_paket])->assertSessionHasErrors('id_paket');
        $this->post('/daftar/paket', [])->assertSessionHasErrors(['id_paket' => 'Pilih satu paket untuk melanjutkan.']);
        $this->assertSame(0, Subscription::query()->withoutGlobalScopes()->count());
    }

    public function test_bayar_membuka_modal_qris_dengan_data_server(): void
    {
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket])->assertRedirect(route('register.plan'));

        $payment = $this->terakhir();
        $this->assertSame('LGN-0001-1', $payment->referensi_gateway);
        $this->assertSame(149000, $payment->jumlah);
        $this->assertSame(PaymentStatus::Menunggu, $payment->status_pembayaran);
        $this->assertEqualsWithDelta(600, $payment->sisaDetik(), 2);

        $this->get('/daftar/paket')->assertOk()
            ->assertSee('Bayar Langganan')->assertSee('LGN-0001-1')->assertSee('<svg', false)
            ->assertSee('Paket Basic · 1 bulan · Kedai Uji')->assertDontSee('<?xml', false)->assertDontSee('Simulasi');

        // Tanpa data pribadi, dengan batas waktu dari config.
        Http::assertSent(fn ($request) => $request['custom_expiry'] === ['expiry_duration' => 10, 'unit' => 'minute']
            && $request['transaction_details'] === ['order_id' => 'LGN-0001-1', 'gross_amount' => 149000]
            && ! str_contains($request->body(), 'contoh.test'));

        // Dimuat ulang: modal tidak terbuka lagi, tidak ada tagihan baru.
        $this->get('/daftar/paket')->assertDontSee('Bayar Langganan');
    }

    public function test_klik_qr_menyalin_alamat_hanya_di_sandbox(): void
    {
        $alamat = 'https://api.sandbox.midtrans.com/v2/qris/00000000-0000-4000-8000-000000000001/qr-code';
        $this->daftar();
        $basic = ['id_paket' => $this->paket('Basic')->id_paket];

        // Sandbox: QR bisa diklik dan alamatnya ada di halaman, tanpa tombol tambahan.
        $this->post('/daftar/paket', $basic);
        $this->get('/daftar/paket')->assertSee('Bayar Langganan')->assertSee('data-salin-qr', false)->assertSee($alamat, false);

        // Midtrans asli: alamat tidak pernah dikirim ke browser walau masih tersimpan di cache.
        config(['midtrans.is_production' => true]);
        $this->post('/daftar/paket', $basic);
        $this->get('/daftar/paket')->assertSee('Bayar Langganan')->assertDontSee('data-salin-qr', false)->assertDontSee('qr-code', false);
    }

    public function test_qris_yang_masih_berlaku_dipakai_ulang_dan_yang_kedaluwarsa_mendapat_order_baru(): void
    {
        $this->daftar();
        $basic = ['id_paket' => $this->paket('Basic')->id_paket];

        $this->post('/daftar/paket', $basic);
        $this->post('/daftar/paket', $basic);
        $this->assertSame(1, Payment::query()->withoutGlobalScope('tenant')->count());

        $this->travel(11)->minutes();
        $this->post('/daftar/paket', $basic);

        $this->assertSame('LGN-0001-2', $this->terakhir()->referensi_gateway);
        $this->assertSame(1, Subscription::query()->withoutGlobalScopes()->count());
    }

    public function test_order_id_yang_sudah_dipakai_di_midtrans_dilewati(): void
    {
        MidtransFake::set('LGN-0001-1', 'expire', 149000);
        $this->daftar();

        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket])->assertSessionHasNoErrors();

        $this->assertSame('LGN-0001-2', $this->terakhir()->referensi_gateway);
        $this->assertSame(PaymentStatus::Gagal, $this->pembayaran('LGN-0001-1')->status_pembayaran);
    }

    public function test_midtrans_gagal_menampilkan_pesan_tanpa_rahasia(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['status_code' => '401', 'status_message' => 'Access denied'], 401)]);
        $this->daftar();

        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket])
            ->assertSessionHasErrors(['payment' => 'Layanan pembayaran sedang tidak bisa dihubungi. Coba lagi beberapa saat.']);

        $this->assertSame(PaymentStatus::Gagal, $this->terakhir()->status_pembayaran);
        $this->get('/daftar/paket')->assertSee('Pembayaran belum bisa dibuat')->assertDontSee(config('midtrans.server_key'));
    }

    public function test_alur_lengkap_bayar_aktif_masuk_dan_email_aktivasi(): void
    {
        Mail::fake();
        config(['app.url' => 'https://ordexa.test']);
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket]);
        $payment = $this->terakhir();
        $status = route('payment.status', $payment->id_pembayaran);

        $this->getJson($status)->assertOk()->assertExactJson(['status' => 'menunggu']);
        $this->notifikasi($payment)->assertOk();
        $this->getJson($status)->assertExactJson(['status' => 'dibayar']);

        $tenant = Tenant::query()->sole();
        $this->assertSame(TenantStatus::Aktif, $tenant->status);
        $this->assertSame($this->paket('Basic')->id_paket, $tenant->id_paket);
        $langganan = Subscription::query()->withoutGlobalScopes()->sole();
        $this->assertSame(SubscriptionStatus::Aktif, $langganan->status);
        $this->assertTrue($langganan->tanggal_mulai->isToday());
        $this->assertTrue($langganan->tanggal_berakhir->isSameDay(today()->addMonthNoOverflow()->subDay()));

        Mail::assertQueued(ActivationMail::class, function (ActivationMail $mail): bool {
            $mail->assertSeeInHtml('Akun Kedai Uji sudah aktif');

            return $mail->hasTo('dimas@contoh.test') && $mail->url === 'https://ordexa.test/dashboard';
        });

        $this->get('/daftar/paket')->assertOk()->assertSee('Pembayaran berhasil')->assertSee('Email aktivasi dikirim ke dimas@contoh.test');
        $this->assertAuthenticatedAs(User::query()->sole());
        $this->get('/dashboard')->assertOk()->assertSee('Paket Basic · aktif');
        $this->get('/daftar/paket')->assertRedirect(route('dashboard'));
    }

    // Masa coba: aktif tanpa QRIS, masuk otomatis, dan dihitung mulai hari itu.
    public function test_masa_coba_langsung_aktif_tanpa_pembayaran(): void
    {
        Mail::fake();
        $this->daftar();
        $this->get('/daftar/paket')->assertSee('Coba gratis 14 hari')->assertSee('Mulai Coba Gratis');
        $this->post('/daftar/paket', ['id_paket' => 'coba'])->assertRedirect(route('register.plan'));
        // Klik ganda tidak membuat masa coba kedua.
        $this->post('/daftar/paket', ['id_paket' => 'coba']);

        $this->assertSame(0, Payment::query()->withoutGlobalScope('tenant')->count());
        $langganan = Subscription::query()->withoutGlobalScopes()->sole();
        $this->assertTrue($langganan->masa_coba);
        $this->assertSame(SubscriptionStatus::Aktif, $langganan->status);
        $this->assertSame($this->paket('Basic')->id_paket, $langganan->id_paket);
        $this->assertTrue($langganan->tanggal_berakhir->isSameDay(today()->addDays(14)));
        $this->assertSame(TenantStatus::Aktif, Tenant::query()->sole()->status);
        Mail::assertQueued(ActivationMail::class, 1);

        $this->get('/daftar/paket')->assertOk()->assertSee('Masa coba gratis aktif')->assertDontSee('Pembayaran berhasil');
        $this->assertAuthenticatedAs(User::query()->sole());
        $this->get('/dashboard')->assertOk()->assertSeeText('Masa coba gratis, sisa 14 hari')->assertSeeText('Masa coba gratis · aktif');
    }

    // Sesi masa coba yang lama juga tidak boleh memasukkan siapa pun.
    public function test_sesi_masa_coba_lama_tidak_memasukkan_siapa_pun(): void
    {
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => 'coba']);
        $this->travel(31)->minutes();

        $this->get('/daftar/paket')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sesi_pendaftaran_lama_tidak_memasukkan_siapa_pun(): void
    {
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket]);
        $this->notifikasi($this->terakhir());

        $this->travel(31)->minutes();

        $this->get('/daftar/paket')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_owner_belum_bayar_yang_masuk_diteruskan_ke_p03_tanpa_sesi_masuk(): void
    {
        $this->daftar();
        $this->flushSession();

        $this->post('/masuk', ['email' => 'dimas@contoh.test', 'password' => 'keliru'])->assertSessionHasErrors(['auth' => 'Email atau kata sandi salah.']);
        $this->get('/daftar/paket')->assertRedirect(route('register.account'));

        $this->post('/masuk', ['email' => 'dimas@contoh.test', 'password' => 'sandirahasia'])->assertRedirect(route('register.plan'));
        $this->assertGuest();
        $this->get('/daftar/paket')->assertOk()->assertSee('Pilih paket langganan')->assertSee('Pilih paket untuk mengaktifkan akun.');
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_status_pembayaran_hanya_untuk_pemiliknya(): void
    {
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket]);
        $url = route('payment.status', $this->terakhir()->id_pembayaran);
        $this->flushSession();

        $this->getJson($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->getJson($url)->assertNotFound();
        $this->actingAs(User::factory()->superAdmin()->create())->getJson($url)->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->daftar(['email' => 'lain@contoh.test']);
        $this->getJson($url)->assertNotFound();
        $this->getJson('/pembayaran/999999/status')->assertNotFound();
    }

    public function test_pendaftaran_dibatasi_per_ip(): void
    {
        foreach (range(1, 10) as $i) {
            $this->flushSession();
            $this->daftar(['email' => "a{$i}@contoh.test", 'nama_usaha' => "Usaha {$i}"]);
        }

        $this->flushSession();
        $this->daftar(['email' => 'a11@contoh.test'])->assertStatus(429);
    }
}
