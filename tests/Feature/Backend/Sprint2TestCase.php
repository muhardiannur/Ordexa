<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\PosProduct;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** Dasar test Sprint 2: Owner aktif dengan Pawoon tiruan yang balasannya bisa diganti per path. */
abstract class Sprint2TestCase extends BillingTestCase
{
    protected const APP_ID = 'APPID-UJI-7731-a9b8';

    protected const SECRET = 'SECRET-UJI-rahasia-c4d2';

    protected const TOKEN = 'token-tiruan-pawoon-bukan-token-asli';

    /** Balasan pengganti per path Pawoon; path lain dijawab PawoonFake. */
    private array $ganti = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::fake(['open-api.pawoon.com/*' => function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            return isset($this->ganti[$path]) ? ($this->ganti[$path])($request) : null;
        }]);
        PawoonFake::install();
    }

    // Atur balasan satu path; null mengembalikan ke tiruan bawaan.
    protected function pawoon(string $path, ?Closure $balasan): void
    {
        $this->ganti[$path] = $balasan;
    }

    // Isian pengaturan outlet yang sah menurut fixture.
    protected function isianPengaturan(): array
    {
        return [
            'id_outlet' => PawoonFake::fixture('outlets')['data'][0]['id'],
            'id_tipe_penjualan' => collect(PawoonFake::fixture('sales-types')['data'])->firstWhere('name', 'Open API')['id'],
            'id_metode_bayar' => collect(PawoonFake::fixture('payment-methods')['data'])->firstWhere('name', 'QRIS Ordexa')['id'],
        ];
    }

    // Lewati dua langkah T-04 untuk Owner yang sudah ada.
    protected function sambungkanPos(User $owner, array $ubah = []): void
    {
        $this->actingAs($owner)->post('/dashboard/pos/kredensial', ['application_id' => self::APP_ID, 'secret_key' => self::SECRET])
            ->assertRedirect('/dashboard/pos?langkah=outlet');
        $this->post('/dashboard/pos/pengaturan', $ubah + $this->isianPengaturan())->assertSessionHasNoErrors();
    }

    // Owner baru; sesi sebelumnya dibersihkan supaya pendaftaran berjalan sebagai tamu.
    protected function owner(string $paket = 'Basic', string $email = 'dimas@contoh.test', bool $pos = true): User
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $owner = $this->ownerAktif($paket, $email);

        if ($pos) {
            $this->sambungkanPos($owner);
            $this->flushSession();
            $this->app['auth']->forgetGuards();
        }

        $this->actingAs($owner);

        return $owner;
    }

    // Jalankan sesuatu sebagai tenant milik Owner.
    protected function sebagai(User $owner, Closure $kerja): mixed
    {
        return app(TenantContext::class)->run($owner->id_tenant, $kerja);
    }

    // Isi cache produk dari Pawoon tiruan lewat tombol di T-14.
    protected function ambilProduk(): void
    {
        $this->post('/dashboard/pos/pemetaan/produk')->assertRedirect('/dashboard/pos/pemetaan');
    }

    protected function menu(User $owner, string $nama, array $ubah = []): Menu
    {
        return $this->sebagai($owner, fn () => Menu::query()->create($ubah + ['nama_menu' => $nama, 'kategori' => 'Kopi', 'harga' => 20000, 'tersedia' => true]));
    }

    protected function cariMenu(User $owner, string $nama): ?Menu
    {
        return $this->sebagai($owner, fn () => Menu::query()->with(['pemetaan.produk', 'grupOpsi.opsi'])->where('nama_menu', $nama)->first());
    }

    // id_produk_pos pasangan menu, atau null bila tidak dipetakan.
    protected function pasangan(User $owner, string $namaMenu): ?string
    {
        return $this->cariMenu($owner, $namaMenu)?->pemetaan?->id_produk_pos;
    }

    protected function produk(User $owner, string $id): ?PosProduct
    {
        return $this->sebagai($owner, fn () => PosProduct::query()->where('id_produk_pos', $id)->first());
    }

    // Anggap onboarding sudah lewat, supaya header setup tidak ikut di halaman yang diuji.
    protected function tuntaskanSetup(User $owner): void
    {
        Tenant::query()->whereKey($owner->id_tenant)->update(['setup_selesai_pada' => now()]);
        $owner->unsetRelation('tenant');
    }

    // Banner halaman yang benar-benar terisi.
    protected function banners($balasan): array
    {
        return array_values(array_filter($balasan->viewData('banners') ?? []));
    }

    protected function assertTanpaRahasia(string $teks): void
    {
        foreach ([self::APP_ID, self::SECRET, self::TOKEN] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $teks);
        }
    }
}
