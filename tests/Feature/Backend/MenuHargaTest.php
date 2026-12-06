<?php

namespace Tests\Feature\Backend;

use App\Models\MenuOptionGroup;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** MNU-7 Harga menu terpetakan mengikuti Pawoon. */
class MenuHargaTest extends Sprint2TestCase
{
    // Ganti harga dan tanda opsi satu produk di Pawoon tiruan.
    private function produkPawoon(string $id, array $ubah): void
    {
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => $p['id'] === $id ? array_merge($p, $ubah) : $p);
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));
    }

    private function perbarui(): void
    {
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'success');
    }

    private function impor(string $id): void
    {
        $this->getJson('/dashboard/menu/impor/produk')->assertOk();
        $this->post('/dashboard/menu/impor', ['produk' => [$id]])->assertSessionHasNoErrors();
    }

    private function isian(User $owner, string $nama, array $ubah = []): array
    {
        $menu = $this->cariMenu($owner, $nama);

        return $ubah + ['nama_menu' => $menu->nama_menu, 'kategori' => $menu->kategori, 'harga' => $menu->harga];
    }

    private function tambahan(User $owner, string $menu): array
    {
        return $this->sebagai($owner, fn () => MenuOptionGroup::query()->where('id_menu', $this->cariMenu($owner, $menu)->id_menu)
            ->with('opsi')->get()->flatMap->opsi->pluck('tambahan_harga', 'nama_opsi')->all());
    }

    public function test_simpan_pemetaan_menyamakan_harga_dan_melengkapi_yang_kosong(): void
    {
        $this->produkPawoon('prd-001', ['has_modifier' => true, 'description' => 'Dari Pawoon']);
        $owner = $this->owner();
        $this->ambilProduk();
        $id = $this->menu($owner, 'Kopi Aren', ['harga' => 20000])->id_menu;

        $this->put('/dashboard/pos/pemetaan', ['pemetaan' => ['prd-001' => $id]])->assertSessionHasNoErrors();

        $menu = $this->cariMenu($owner, 'Kopi Aren');
        $this->assertSame([25000, 'Dari Pawoon', 'Kopi Aren'], [$menu->harga, $menu->deskripsi, $menu->nama_menu]);
        $this->assertNotEmpty($this->tambahan($owner, 'Kopi Aren'));
        $this->get('/dashboard/pos/pemetaan')->assertSee('1 menu mengikuti harga baru dari Pawoon: Kopi Aren.');
        $this->get('/dashboard/pos/pemetaan')->assertDontSee('mengikuti harga baru');
    }

    public function test_perbarui_membawa_harga_baru_termasuk_opsi_tambahan(): void
    {
        $this->produkPawoon('prd-001', ['has_modifier' => true]);
        $owner = $this->owner();
        $this->impor('prd-001');

        $this->produkPawoon('prd-001', ['has_modifier' => true, 'price' => 30000]);
        $opsi = PawoonFake::fixture('modifiers')['data'];
        $opsi[0]['price'] = 4000;
        $this->pawoon('/modifier-groups/grp-001/modifiers', fn () => Http::response(['data' => $opsi, 'meta' => ['total' => count($opsi)]]));
        $this->perbarui();

        $this->assertSame(30000, $this->cariMenu($owner, 'Es Kopi Susu Aren')->harga);
        $this->assertContains(4000, $this->tambahan($owner, 'Es Kopi Susu Aren'));
        $this->get('/dashboard/menu')->assertSee('1 menu mengikuti harga baru dari Pawoon: Es Kopi Susu Aren.');
    }

    public function test_form_tidak_bisa_mengubah_harga_menu_terpetakan(): void
    {
        $this->produkPawoon('prd-001', ['has_modifier' => true]);
        $owner = $this->owner();
        $this->impor('prd-001');
        $menu = $this->cariMenu($owner, 'Es Kopi Susu Aren');
        $sebelum = $this->tambahan($owner, 'Es Kopi Susu Aren');
        $grup = $this->sebagai($owner, fn () => MenuOptionGroup::query()->with('opsi')->firstOrFail());
        $kiriman = [['id_grup' => $grup->id_grup, 'nama_grup' => $grup->nama_grup, 'wajib' => 0,
            'opsi' => $grup->opsi->map(fn ($o): array => ['id_opsi' => $o->id_opsi, 'nama_opsi' => $o->nama_opsi, 'tambahan_harga' => 1])->all()]];

        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian($owner, 'Es Kopi Susu Aren', ['harga' => 1000, 'grup' => $kiriman]))->assertSessionHasNoErrors();

        $this->assertSame(25000, $this->cariMenu($owner, 'Es Kopi Susu Aren')->harga);
        $this->assertSame($sebelum, $this->tambahan($owner, 'Es Kopi Susu Aren'));
        $this->get("/dashboard/menu/{$menu->id_menu}/ubah")->assertOk()->assertSee('x-bind:readonly="terkunci"', false);

        // Dilepas: harga bebas lagi.
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian($owner, 'Es Kopi Susu Aren', ['harga' => 27000, 'id_produk_pos' => '']))->assertSessionHasNoErrors();
        $this->assertSame(27000, $this->cariMenu($owner, 'Es Kopi Susu Aren')->harga);
    }

    public function test_harga_nol_di_pawoon_tidak_disalin(): void
    {
        $owner = $this->owner();
        $this->impor('prd-002');
        $this->produkPawoon('prd-002', ['price' => 0]);
        $this->perbarui();

        $menu = $this->cariMenu($owner, 'Cafe Latte');
        $this->assertSame(28000, $menu->harga);
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian($owner, 'Cafe Latte', ['harga' => 31000]))->assertSessionHasNoErrors();
        $this->assertSame(31000, $this->cariMenu($owner, 'Cafe Latte')->harga);
    }

    public function test_simpan_form_tanpa_ganti_pasangan_tidak_mengisi_ulang_opsi_yang_dihapus(): void
    {
        $this->produkPawoon('prd-001', ['has_modifier' => true]);
        $owner = $this->owner();
        $this->impor('prd-001');
        $menu = $this->cariMenu($owner, 'Es Kopi Susu Aren');

        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian($owner, 'Es Kopi Susu Aren', ['grup' => '', 'id_produk_pos' => 'prd-001']))->assertSessionHasNoErrors();

        $this->assertSame([], $this->tambahan($owner, 'Es Kopi Susu Aren'));
    }
}
