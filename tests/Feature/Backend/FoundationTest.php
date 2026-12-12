<?php

namespace Tests\Feature\Backend;

use App\Enums\TenantStatus;
use App\Logging\SaringRahasia;
use App\Models\PosIntegration;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/** Fondasi backend 1.1: skema, autentikasi, rahasia, locale, dan seeder. */
class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_tabel_ada(): void
    {
        foreach (['tenants', 'users', 'subscription_plans', 'subscriptions', 'menus', 'menu_option_groups', 'menu_options', 'tables', 'pos_integrations', 'pos_products', 'menu_pos_mappings', 'orders', 'order_items', 'payments', 'sync_logs', 'notifications', 'jobs', 'failed_jobs', 'sessions', 'cache', 'password_reset_tokens'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_login_memakai_kata_sandi_hash(): void
    {
        $user = User::factory()->create(['email' => 'a@contoh.test']);

        $this->assertNotSame('password', $user->getRawOriginal('kata_sandi_hash'));
        $this->assertFalse(Auth::attempt(['email' => 'a@contoh.test', 'password' => 'salah']));
        $this->assertTrue(Auth::attempt(['email' => 'a@contoh.test', 'password' => 'password']));
        $this->assertArrayNotHasKey('kata_sandi_hash', $user->toArray());
    }

    public function test_token_reset_sandi_bisa_dibuat(): void
    {
        $user = User::factory()->create();

        $token = Password::createToken($user);

        $this->assertTrue(Password::tokenExists($user, $token));
    }

    public function test_peran_dan_tenant_tidak_bisa_diisi_massal(): void
    {
        $user = new User(['nama' => 'X', 'email' => 'x@contoh.test', 'peran' => 'super-admin', 'id_tenant' => 99]);
        $tenant = new Tenant(['nama_usaha' => 'X', 'status' => TenantStatus::Aktif]);

        $this->assertNull($user->peran);
        $this->assertNull($user->id_tenant);
        $this->assertNull($tenant->status);
    }

    public function test_kredensial_pos_terenkripsi_dan_tidak_pernah_ikut_json(): void
    {
        $tenant = Tenant::factory()->create();

        app(TenantContext::class)->run($tenant, function (): void {
            $integration = PosIntegration::query()->create([
                'application_id_terenkripsi' => 'APP-ID-RAHASIA-9a1b',
                'secret_key_terenkripsi' => 'SECRET-RAHASIA-d4f1',
                'access_token_terenkripsi' => 'TOKEN-RAHASIA-zz',
            ]);

            $raw = (array) DB::table('pos_integrations')->first();
            $this->assertStringNotContainsString('RAHASIA', implode('|', $raw));
            $this->assertSame('SECRET-RAHASIA-d4f1', $integration->fresh()->secret_key_terenkripsi);
            $this->assertStringNotContainsString('RAHASIA', $integration->fresh()->toJson());
            $this->assertSame('d4f1', $integration->empatTerakhir('secret_key_terenkripsi'));

            $this->expectException(InvalidArgumentException::class);
            $integration->empatTerakhir('access_token_terenkripsi');
        });
    }

    public function test_log_menyamarkan_rahasia(): void
    {
        $file = storage_path('logs/uji-saring.log');
        @unlink($file);
        config([
            'logging.channels.uji' => ['driver' => 'single', 'path' => $file, 'tap' => [SaringRahasia::class]],
            'midtrans.server_key' => 'Mid-server-KUNCIRAHASIA123',
        ]);

        Log::channel('uji')->error('Gagal: Authorization: Bearer abcdefgh12345678 kunci Mid-server-KUNCIRAHASIA123 {"client_secret":"S3CR3T-NILAI"}', [
            'headers' => ['Authorization' => 'Bearer qwertyuiop123456'],
            'body' => ['client_secret' => 'RAHASIA-BODY', 'grant_type' => 'client_credentials'],
            'access_token' => 'TOKEN-KONTEKS',
            'exception' => new RuntimeException('password=SandiBocor123 ditolak'),
        ]);

        $isi = file_get_contents($file);
        @unlink($file);

        foreach (['abcdefgh12345678', 'KUNCIRAHASIA123', 'S3CR3T-NILAI', 'qwertyuiop123456', 'RAHASIA-BODY', 'TOKEN-KONTEKS', 'SandiBocor123'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $isi, $rahasia);
        }
        $this->assertStringContainsString('client_credentials', $isi);
        $this->assertStringContainsString('RuntimeException', $isi);
    }

    public function test_semua_channel_log_memakai_penyaring(): void
    {
        foreach (['single', 'daily', 'slack', 'papertrail', 'stderr', 'syslog', 'errorlog'] as $channel) {
            $this->assertContains(SaringRahasia::class, config("logging.channels.$channel.tap", []), $channel);
        }
    }

    public function test_locale_zona_waktu_dan_galat_bahasa_indonesia(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $errors = Validator::make(['email' => 'salah'], ['email' => 'email', 'nama_usaha' => 'required'])->errors();

        $this->assertSame('Tulis email dengan format yang benar, misalnya nama@email.com.', $errors->first('email'));
        $this->assertSame('Nama usaha wajib diisi.', $errors->first('nama_usaha'));
    }

    public function test_terjemahan_validasi_lengkap(): void
    {
        $en = Arr::dot(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'));
        $id = Arr::dot(require lang_path('id/validation.php'));

        $kurang = array_filter(array_keys($en), fn (string $key) => ! str_starts_with($key, 'custom') && $key !== 'attributes' && ! array_key_exists($key, $id));

        $this->assertSame([], array_values($kurang));
    }

    public function test_konfigurasi_layanan_dibaca_dari_config(): void
    {
        $this->assertTrue(config('midtrans.fake'));
        $this->assertFalse(config('midtrans.is_production'));
        $this->assertTrue(config('pawoon.fake'));
        $this->assertSame('https://open-api.pawoon.com', config('pawoon.base_url'));
        $this->assertSame([1, 5, 15], config('pawoon.retry_delays'));
    }

    public function test_env_example_tidak_memuat_rahasia(): void
    {
        $contoh = file_get_contents(base_path('.env.example'));

        $this->assertDoesNotMatchRegularExpression('/Mid-(server|client)-/', $contoh);
        $this->assertMatchesRegularExpression('/^MIDTRANS_SERVER_KEY=\s*$/m', $contoh);
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*$/m', $contoh);
    }

    public function test_kode_pesanan_berurutan_per_tenant(): void
    {
        [$a, $b] = Tenant::factory()->count(2)->create()->all();

        $this->assertSame(['ODX-0001', 'ODX-0002'], [$a->kodePesananBerikutnya(), $a->kodePesananBerikutnya()]);
        $this->assertSame('ODX-0001', $b->kodePesananBerikutnya());
        $this->assertSame(2, $a->fresh()->nomor_pesanan_terakhir);
    }

    public function test_layout_dasbor_membaca_peran_dan_nama_pengguna_yang_masuk(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->superAdmin()->create(['nama' => 'Admin Uji']));

        $this->blade("@extends('layouts.dashboard')")
            ->assertDontSee('Panel Super Admin')
            ->assertSee('Admin Uji')
            ->assertDontSee('notification-panel', false);
    }

    public function test_seeder_aman_dijalankan_ulang(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = [User::count(), Tenant::count(), DB::table('payments')->count()];
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, [User::count(), Tenant::count(), DB::table('payments')->count()]);
    }

    public function test_seeder_super_admin_menolak_sandi_lemah_di_luar_lokal(): void
    {
        $this->app['env'] = 'production';
        config(['ordexa.seed.admin_email' => 'admin@contoh.test', 'ordexa.seed.password' => 'pendek']);

        $this->expectException(RuntimeException::class);

        (new SuperAdminSeeder)->run();
    }
}
