<?php

namespace Tests\Feature\Backend;

use App\Enums\TenantStatus;
use App\Models\Menu;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Backend 1.2: peran, konteks tenant, kerangka rute. */
class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        // Rute uji dengan susunan middleware yang sama seperti routes/owner.php.
        Route::middleware(['web', 'auth', 'role:owner', 'tenant.active', 'tenant'])->group(function (): void {
            Route::get('/uji/menu', fn () => Menu::query()->pluck('id_tenant')->unique()->values());
            Route::get('/uji/menu/{menu}', fn (Menu $menu) => $menu->nama_menu);
        });
        Route::middleware(['web', 'tenant'])->get('/uji-pelanggan/{tenant}', fn (string $tenant) => Menu::query()->count());
    }

    public function test_tamu_diarahkan_ke_masuk(): void
    {
        foreach (['/dashboard', '/admin'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_peran_yang_salah_ditolak(): void
    {
        $this->actingAs($this->owner('dimas@kedairimbun.test'))->get('/admin')->assertForbidden()->assertSee('Akses ditolak');
        $this->actingAs(User::query()->where('email', 'admin@ordexa.test')->firstOrFail())->get('/dashboard')->assertForbidden();
    }

    public function test_owner_hanya_melihat_data_tenantnya_dan_konteks_dilepas_sesudahnya(): void
    {
        $owner = $this->owner('sari@seduhpagi.test');

        $this->actingAs($owner)->getJson('/uji/menu')->assertOk()->assertExactJson([$owner->id_tenant]);
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_route_model_binding_mengikuti_tenant(): void
    {
        $menu = fn (string $slug) => Menu::query()->withoutGlobalScopes()
            ->where('id_tenant', Tenant::query()->where('slug', $slug)->value('id_tenant'))->firstOrFail();
        $this->actingAs($this->owner('dimas@kedairimbun.test'));

        $milikSendiri = $menu('kedai-rimbun');
        $this->get('/uji/menu/'.$milikSendiri->id_menu)->assertOk()->assertSee($milikSendiri->nama_menu);
        $this->get('/uji/menu/'.$menu('seduh-pagi')->id_menu)->assertNotFound();
    }

    public function test_owner_dikeluarkan_bila_tenant_ditangguhkan_saat_sedang_masuk(): void
    {
        $owner = $this->owner('dimas@kedairimbun.test');
        $this->actingAs($owner)->get('/dashboard')->assertOk();

        $owner->tenant->forceFill(['status' => TenantStatus::Ditangguhkan])->save();
        $owner->unsetRelation('tenant');

        $this->get('/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('auth');
        $this->assertGuest();
    }

    public function test_slug_tenant_di_url_memasang_konteks_dan_slug_asing_404(): void
    {
        $this->get('/uji-pelanggan/kedai-rimbun')->assertOk()->assertSee('5');
        $this->get('/uji-pelanggan/tidak-ada')->assertNotFound();
    }

    public function test_dasbor_menampilkan_nama_usaha_dan_paket(): void
    {
        $this->actingAs($this->owner('dimas@kedairimbun.test'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Kedai Rimbun')
            ->assertSee('Paket Basic · aktif')
            ->assertSee('Dimas Prasetyo')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('Seduh Pagi');
    }

    public function test_dasbor_super_admin(): void
    {
        $this->actingAs(User::query()->where('email', 'admin@ordexa.test')->firstOrFail())->get('/admin')
            ->assertOk()->assertDontSee('Panel Super Admin')->assertDontSee('notification-panel', false);
    }

    public function test_toast_dari_flash_tampil_sekali(): void
    {
        // Konvensi controller: redirect()->with('toast', [...]).
        Route::middleware(['web', 'auth'])->post('/uji/simpan', fn () => redirect()->route('dashboard')
            ->with('toast', ['variant' => 'success', 'message' => 'Tersimpan uji']));
        $this->actingAs($this->owner('dimas@kedairimbun.test'));

        $this->followingRedirects()->post('/uji/simpan')->assertSee('Tersimpan uji');
        $this->get('/dashboard')->assertDontSee('Tersimpan uji');
    }

    private function owner(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
