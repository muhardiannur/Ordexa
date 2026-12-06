<?php

namespace Tests\Feature\Backend;

use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** MNU-7 Opsi Tambahan dan varian Pawoon. */
class MenuOpsiPawoonTest extends Sprint2TestCase
{
    // Tandai produk tertentu punya opsi di daftar produk tiruan.
    private function produkBeropsi(array $id): void
    {
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => in_array($p['id'], $id, true) ? array_merge($p, ['has_modifier' => true]) : $p);
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));
    }

    private function muatDanImpor(array $id): void
    {
        $this->getJson('/dashboard/menu/impor/produk')->assertOk();
        $this->post('/dashboard/menu/impor', ['produk' => $id])->assertSessionHasNoErrors();
    }

    private function grup(User $owner, string $menu): array
    {
        return $this->sebagai($owner, fn () => MenuOptionGroup::query()->where('id_menu', $this->cariMenu($owner, $menu)->id_menu)->with('opsi')->get()->all());
    }

    public function test_impor_membawa_grup_opsi_beserta_nomor_pawoon(): void
    {
        $owner = $this->owner();
        $this->produkBeropsi(['prd-001']);

        $this->muatDanImpor(['prd-001', 'prd-002']);

        [$grup] = $this->grup($owner, 'Es Kopi Susu Aren');
        $this->assertSame(['grp-001', 'Add-Ons', false, 0, 2], [$grup->id_grup_pos, $grup->nama_grup, $grup->wajib, $grup->min_pilih, $grup->maks_pilih]);
        $this->assertSame(['mod-001' => 1500, 'mod-002' => 2000], $grup->opsi->pluck('tambahan_harga', 'id_opsi_pos')->all());
        $this->assertSame([], $this->grup($owner, 'Cafe Latte'));
    }

    public function test_perbarui_tidak_menggandakan_dan_simpan_form_mempertahankan_asal(): void
    {
        $owner = $this->owner();
        $this->produkBeropsi(['prd-001']);
        $this->pawoon('/products/prd-001/modifier-groups', fn () => Http::response(['data' => [['id' => 'grp-009', 'name' => 'Es', 'is_one_option' => true, 'min_selected' => 0, 'max_selected' => 0]], 'meta' => ['total' => 1]]));
        $this->muatDanImpor(['prd-001']);
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'success');

        $grup = $this->grup($owner, 'Es Kopi Susu Aren');
        $this->assertCount(1, $grup);
        $this->assertSame([0, 1], [$grup[0]->min_pilih, $grup[0]->maks_pilih]);

        $menu = $this->cariMenu($owner, 'Es Kopi Susu Aren');
        $this->put("/dashboard/menu/{$menu->id_menu}", [
            'nama_menu' => $menu->nama_menu, 'kategori' => $menu->kategori, 'harga' => $menu->harga,
            'grup' => [['id_grup' => $grup[0]->id_grup, 'nama_grup' => 'Es batu', 'wajib' => 0, 'opsi' => $grup[0]->opsi->map(fn (MenuOption $o): array => ['id_opsi' => $o->id_opsi, 'nama_opsi' => $o->nama_opsi, 'tambahan_harga' => $o->tambahan_harga])->all()]],
        ])->assertSessionHasNoErrors();

        [$sesudah] = $this->grup($owner, 'Es Kopi Susu Aren');
        $this->assertSame(['grp-009', 'Es batu', 1, 'mod-001'], [$sesudah->id_grup_pos, $sesudah->nama_grup, $sesudah->maks_pilih, $sesudah->opsi->first()->id_opsi_pos]);
    }

    public function test_opsi_gagal_dibaca_menyusul_di_pembaruan_berikutnya(): void
    {
        $owner = $this->owner();
        $this->produkBeropsi(['prd-001']);
        $this->pawoon('/products/prd-001/modifier-groups', fn () => Http::response(['message' => 'rusak'], 500));
        $this->muatDanImpor(['prd-001']);
        $this->assertSame([], $this->grup($owner, 'Es Kopi Susu Aren'));

        $this->pawoon('/products/prd-001/modifier-groups', null);
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'success');
        $this->assertCount(1, $this->grup($owner, 'Es Kopi Susu Aren'));
    }

    public function test_varian_diwakili_induk_dan_induk_tanpa_varian_tetap_tampil(): void
    {
        $this->owner();
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => in_array($p['id'], ['prd-006', 'prd-002'], true) ? array_merge($p, ['has_variant' => true, 'price' => 1000]) : $p);
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));

        $id = array_column($this->getJson('/dashboard/menu/impor/produk')->assertOk()->json('produk'), 'id_produk_pos');

        // prd-006 punya varian, prd-002 bertanda punya varian tetapi daftarnya kosong.
        $this->assertContains('prd-006', $id);
        $this->assertNotContains('var-001', $id);
        $this->assertContains('prd-002', $id);
    }

    public function test_daftar_varian_diminta_dengan_outlet(): void
    {
        $this->owner();
        $this->getJson('/dashboard/menu/impor/produk')->assertOk();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/products/prd-006/variants') && str_contains($request->url(), 'outlet_id='));
    }
}
