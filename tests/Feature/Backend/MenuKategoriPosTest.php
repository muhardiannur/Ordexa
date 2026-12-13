<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** Kategori menu terhubung ikut berubah bila kategori produknya berubah di Pawoon. */
class MenuKategoriPosTest extends Sprint2TestCase
{
    // Pawoon mengirim produk prd-001 dengan kategori tertentu (null: tanpa kategori).
    private function pawoonKategori(?string $idKategori): void
    {
        $produk = collect(PawoonFake::fixture('products')['data'])->firstWhere('id', 'prd-001');
        $produk['product_category_id'] = $idKategori;
        $this->pawoon('/products', fn () => Http::response(['data' => [$produk], 'meta' => ['total' => 1]]));
    }

    // Menu terhubung ke prd-001 dengan kategori awal tertentu, setelah cache produk terisi dari fixture.
    private function menuTerhubung(string $kategori)
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $menu = $this->menu($owner, 'Es Kopi Susu Aren', ['kategori' => $kategori, 'harga' => 25000]);
        $this->sebagai($owner, fn () => MenuPosMapping::query()->create(['id_menu' => $menu->id_menu, 'id_produk_pos' => 'prd-001']));

        return [$owner, $menu];
    }

    private function kategoriMenu($owner, $menu): string
    {
        return $this->sebagai($owner, fn () => Menu::query()->findOrFail($menu->id_menu)->kategori);
    }

    public function test_produk_jadi_tanpa_kategori_di_pawoon_menu_masuk_lainnya(): void
    {
        [$owner, $menu] = $this->menuTerhubung('Kopi');
        $this->pawoonKategori(null);

        $this->post('/dashboard/pos/pemetaan/produk');

        $this->assertSame('Lainnya', $this->kategoriMenu($owner, $menu));
    }

    public function test_kategori_baru_di_pawoon_diikuti_menu(): void
    {
        [$owner, $menu] = $this->menuTerhubung('Kopi');
        $this->pawoonKategori('kat-makanan');

        $this->post('/dashboard/pos/pemetaan/produk');

        $this->assertSame('Makanan', $this->kategoriMenu($owner, $menu));
    }

    public function test_kategori_yang_diganti_owner_sendiri_tidak_ditimpa(): void
    {
        [$owner, $menu] = $this->menuTerhubung('Minuman Spesial');
        $this->pawoonKategori(null);

        $this->post('/dashboard/pos/pemetaan/produk');

        $this->assertSame('Minuman Spesial', $this->kategoriMenu($owner, $menu));
    }

    public function test_kategori_tidak_berubah_di_pawoon_menu_dibiarkan(): void
    {
        [$owner, $menu] = $this->menuTerhubung('Kopi');
        $this->pawoonKategori('kat-kopi');

        $this->post('/dashboard/pos/pemetaan/produk');

        $this->assertSame('Kopi', $this->kategoriMenu($owner, $menu));
    }
}
