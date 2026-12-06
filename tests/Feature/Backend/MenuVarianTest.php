<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\MenuOptionGroup;
use App\Models\MenuPosMapping;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** MNU-7 Satu menu dengan pilihan varian Pawoon. */
class MenuVarianTest extends Sprint2TestCase
{
    private function imporSusu(): User
    {
        $owner = $this->owner();
        $this->getJson('/dashboard/menu/impor/produk')->assertOk();
        $this->post('/dashboard/menu/impor', ['produk' => ['prd-006']])->assertSessionHasNoErrors();

        return $owner;
    }

    // Varian yang dikirim Pawoon diganti dengan daftar ini.
    private function varian(array $data): void
    {
        $this->pawoon('/products/prd-006/variants', fn () => Http::response(['data' => $data, 'meta' => ['total' => count($data)]]));
    }

    private function fixtureVarian(): array
    {
        return PawoonFake::fixture('product-variants')['data'];
    }

    private function perbarui(): void
    {
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'success');
    }

    private function grup(User $owner, string $menu = 'Susu Segar'): array
    {
        return $this->sebagai($owner, fn () => MenuOptionGroup::query()->where('id_menu', $this->cariMenu($owner, $menu)->id_menu)->with('opsi')->orderBy('id_grup')->get()->all());
    }

    private function pilihan(User $owner, string $menu = 'Susu Segar'): array
    {
        return $this->grup($owner, $menu)[0]->opsi->sortBy('id_opsi')->pluck('tambahan_harga', 'nama_opsi')->all();
    }

    private function terpetakan(User $owner, string $menu = 'Susu Segar'): bool
    {
        return $this->sebagai($owner, fn () => $this->cariMenu($owner, $menu)->load('grupOpsi.opsi.produkVarian')->sudahTerpetakan()
            && Menu::query()->terpetakan()->where('nama_menu', $menu)->exists());
    }

    public function test_impor_membuat_satu_menu_dengan_grup_varian(): void
    {
        $owner = $this->imporSusu();

        $this->assertSame(12000, $this->cariMenu($owner, 'Susu Segar')->harga);
        [$grup] = $this->grup($owner);
        $this->assertSame(['Varian', true, true, 1, 1, 'prd-006'], [$grup->nama_grup, $grup->dari_varian, $grup->wajib, $grup->min_pilih, $grup->maks_pilih, $grup->id_grup_pos]);
        $this->assertSame(['Strawberry' => 0, 'Cokelat' => 1000], $this->pilihan($owner));
        $this->assertSame(['var-002', 'var-001'], $grup->opsi->sortBy('id_opsi')->pluck('id_produk_pos')->values()->all());
        $this->assertTrue($this->terpetakan($owner));
    }

    public function test_pembaruan_menambah_varian_baru_tanpa_menimpa_nama(): void
    {
        $owner = $this->imporSusu();
        $this->sebagai($owner, fn () => $this->grup($owner)[0]->opsi->firstWhere('nama_opsi', 'Cokelat')->update(['nama_opsi' => 'Cokelat Premium', 'tambahan_harga' => 5000]));
        $this->varian([...$this->fixtureVarian(), ['id' => 'var-003', 'name' => 'Susu Segar - Vanila', 'price' => 15000, 'sellable' => true]]);

        $this->perbarui();
        $this->perbarui();

        $this->assertSame(['Strawberry' => 0, 'Cokelat Premium' => 1000, 'Vanila' => 3000], $this->pilihan($owner));
        $this->assertSame(12000, $this->cariMenu($owner, 'Susu Segar')->harga);
    }

    public function test_varian_hilang_ditandai_dan_menu_tanpa_varian_dianggap_belum_dipetakan(): void
    {
        $owner = $this->imporSusu();
        $this->varian([$this->fixtureVarian()[0]]);
        $this->perbarui();

        $this->assertCount(2, $this->pilihan($owner));
        $this->assertTrue($this->terpetakan($owner));
        $menu = $this->cariMenu($owner, 'Susu Segar');
        $this->get("/dashboard/menu/{$menu->id_menu}/ubah")->assertOk()->assertSee('\u0022hilang\u0022:true', false);

        $this->varian([]);
        $this->perbarui();
        $this->assertFalse($this->terpetakan($owner));

        $this->varian($this->fixtureVarian());
        $this->perbarui();
        $this->assertTrue($this->terpetakan($owner));
    }

    public function test_pemetaan_manual_memasang_grup_dan_melepas_menghapusnya(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $menu = $this->menu($owner, 'Susu', ['harga' => 20000]);

        // Varian tidak bisa dipasangkan langsung.
        $this->put('/dashboard/pos/pemetaan', ['pemetaan' => ['var-001' => $menu->id_menu]])->assertSessionHasErrors();

        $this->put('/dashboard/pos/pemetaan', ['pemetaan' => ['prd-006' => $menu->id_menu]])->assertSessionHasNoErrors();
        $this->assertSame(['Strawberry' => 0, 'Cokelat' => 1000], $this->pilihan($owner, 'Susu'));
        $this->assertSame(12000, $this->cariMenu($owner, 'Susu')->harga);

        $this->put('/dashboard/pos/pemetaan', ['pemetaan' => ['prd-006' => '']])->assertSessionHasNoErrors();
        $this->assertSame([], $this->grup($owner, 'Susu'));
    }

    public function test_pasangan_lama_ke_varian_dilepas_saat_pembaruan(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $menu = $this->menu($owner, 'Susu Cokelat');
        $this->sebagai($owner, fn () => MenuPosMapping::query()->create(['id_menu' => $menu->id_menu, 'id_produk_pos' => 'var-001']));

        $this->perbarui();

        $this->assertNull($this->pasangan($owner, 'Susu Cokelat'));
    }

    public function test_form_hanya_mengubah_nama_dan_harga_pilihan_varian(): void
    {
        $owner = $this->imporSusu();
        $menu = $this->cariMenu($owner, 'Susu Segar');
        [$grup] = $this->grup($owner);
        $dasar = ['nama_menu' => $menu->nama_menu, 'kategori' => $menu->kategori, 'harga' => $menu->harga];
        $pertama = $grup->opsi->sortBy('id_opsi')->first();

        $this->put("/dashboard/menu/{$menu->id_menu}", $dasar + ['grup' => [[
            'id_grup' => $grup->id_grup, 'nama_grup' => 'Rasa', 'wajib' => 0,
            'opsi' => [['id_opsi' => $pertama->id_opsi, 'nama_opsi' => 'Stroberi', 'tambahan_harga' => 500], ['nama_opsi' => 'Selundupan', 'tambahan_harga' => 0]],
        ]]])->assertSessionHasNoErrors();

        [$sesudah] = $this->grup($owner);
        $this->assertSame(['Rasa', true], [$sesudah->nama_grup, $sesudah->wajib]);
        $this->assertSame(['Stroberi' => 0, 'Cokelat' => 1000], $this->pilihan($owner));

        // Grup yang tidak ikut dikirim tetap ada.
        $this->put("/dashboard/menu/{$menu->id_menu}", $dasar + ['grup' => ''])->assertSessionHasNoErrors();
        $this->assertCount(1, $this->grup($owner));
    }

    public function test_opsi_tambahan_induk_ikut_terbawa_di_samping_varian(): void
    {
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => $p['id'] === 'prd-006' ? array_merge($p, ['has_modifier' => true]) : $p);
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));

        $owner = $this->imporSusu();

        $this->assertSame(['Varian', 'Add-Ons'], array_map(fn (MenuOptionGroup $g): string => $g->nama_grup, $this->grup($owner)));
    }
}
