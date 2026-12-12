<?php

namespace Tests\Feature\Backend;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Backend 1.3: P-04 Login dan Keluar. */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_halaman_masuk_tampil_dengan_form_ke_rute_asli(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke Ordexa')->assertSee('action="'.url('/masuk').'"', false);
    }

    public function test_owner_ke_dashboard_dan_super_admin_ke_admin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->superAdmin()->create();

        $this->masuk($owner->email)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->post('/keluar');

        $this->masuk($admin->email)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_session_diperbarui_saat_masuk(): void
    {
        $user = User::factory()->create();
        $this->get('/masuk');
        $sebelum = session()->getId();

        $this->masuk($user->email);

        $this->assertNotSame($sebelum, session()->getId());
    }

    public function test_pesan_salah_sama_untuk_sandi_salah_dan_email_tidak_terdaftar(): void
    {
        $user = User::factory()->create();

        foreach ([[$user->email, 'keliru'], ['tidak-ada@contoh.test', 'password']] as [$email, $sandi]) {
            $this->from('/masuk')->masuk($email, $sandi)
                ->assertRedirect('/masuk')
                ->assertSessionHasErrors(['auth' => 'Email atau kata sandi salah.']);
            $this->assertGuest();
        }

        $this->assertNull(session()->getOldInput('password'));
        $this->assertSame('tidak-ada@contoh.test', session()->getOldInput('email'));
    }

    public function test_isian_kosong_menjadi_galat_per_field(): void
    {
        $this->post('/masuk', [])->assertSessionHasErrors(['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);
    }

    public function test_dibatasi_setelah_lima_percobaan_gagal_termasuk_sandi_benar(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->masuk($user->email, 'keliru');
        }

        $this->masuk($user->email)->assertSessionHasErrors('auth');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('auth'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->masuk($user->email)->assertRedirect(route('dashboard'));
    }

    public function test_dibatasi_per_ip_walau_email_berganti(): void
    {
        foreach (range(1, 30) as $i) {
            $this->masuk("acak{$i}@contoh.test", 'x');
        }
        $user = User::factory()->create();

        $this->masuk($user->email)->assertSessionHasErrors('auth');
        $this->assertGuest();
    }

    /** Tenant menunggu pembayaran diteruskan ke P-03: lihat RegistrationTest. */
    public function test_tenant_ditangguhkan_atau_nonaktif_ditolak(): void
    {
        foreach ([TenantStatus::Ditangguhkan, TenantStatus::Nonaktif] as $status) {
            RateLimiter::clear('masuk-ip:127.0.0.1');
            $user = User::factory()->for(Tenant::factory()->state(['status' => $status]))->create();

            $this->masuk($user->email)->assertSessionHasErrors('auth');
            $this->assertGuest();

            // Dengan kata sandi salah, status tenant tidak terungkap.
            $this->masuk($user->email, 'keliru')->assertSessionHasErrors(['auth' => 'Email atau kata sandi salah.']);
        }
    }

    public function test_langganan_berakhir_tetap_boleh_masuk(): void
    {
        $this->seed(DatabaseSeeder::class);
        \DB::table('subscriptions')->update(['status' => 'berakhir']);

        $this->masuk('dimas@kedairimbun.test')->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_tujuan_semula_dipakai_hanya_bila_sesuai_peran(): void
    {
        $owner = User::factory()->create();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->masuk($owner->email)->assertRedirect(url('/dashboard'));
        $this->post('/keluar');

        foreach ([url('/admin/tenant'), 'https://jahat.test/dashboard', url('/').'.jahat.test/dashboard', url('/dashboardpalsu')] as $tujuan) {
            $this->withSession(['url.intended' => $tujuan]);
            $this->masuk($owner->email)->assertRedirect(route('dashboard'));
            $this->post('/keluar');
        }
    }

    public function test_halaman_lintas_peran_dibatasi_dan_halaman_super_admin_terbuka(): void
    {
        // Owner tidak boleh membuka halaman Super Admin, dan sebaliknya.
        $this->actingAs(User::factory()->create());
        // Laporan kini punya halaman sendiri; owner tanpa paket tidak punya fitur laporan, jadi 404 (KT-10).
        $this->get('/dashboard/laporan')->assertNotFound();
        $this->get('/admin/tenant')->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create());
        // Halaman tenant dan paket Super Admin kini sudah dibuat (S-02, S-04).
        foreach (['/admin/tenant', '/admin/paket'] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('Halaman ini sedang disiapkan');
        }
    }

    public function test_keluar_mengakhiri_sesi_dan_kembali_ke_masuk(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/keluar')->assertStatus(405);
    }

    public function test_pengguna_yang_sudah_masuk_tidak_melihat_halaman_masuk(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get('/masuk')->assertRedirect(route('admin.dashboard'));
    }

    private function masuk(string $email, string $sandi = 'password'): TestResponse
    {
        return $this->post('/masuk', ['email' => $email, 'password' => $sandi]);
    }

    public function test_landing_mengarah_ke_dasbor_bila_sudah_masuk(): void
    {
        $this->get('/')->assertSee('Daftar Sekarang')->assertDontSee('Buka Dasbor');

        $this->actingAs(User::factory()->create());
        $this->get('/')->assertSee('Buka Dasbor')->assertSee(route('dashboard'))->assertDontSee('Daftar Sekarang');

        $this->actingAs(User::factory()->superAdmin()->create());
        $this->get('/')->assertSee(route('admin.dashboard'))->assertDontSee('Daftar Sekarang');
    }
}
