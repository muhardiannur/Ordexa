<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/** MNU-7 Impor Menu dari Pawoon. */
class MenuImportTest extends Sprint2TestCase
{
    private function produkImpor(): array
    {
        return collect($this->getJson('/dashboard/menu/impor/produk')->assertOk()->json('produk'))->keyBy('id_produk_pos')->all();
    }

    private function impor(array $id)
    {
        return $this->from('/dashboard/menu')->post('/dashboard/menu/impor', ['produk' => $id]);
    }

    private function jumlah(User $owner, string $model = Menu::class): int
    {
        return $this->sebagai($owner, fn () => $model::query()->count());
    }

    public function test_daftar_produk_beserta_alasan_yang_tidak_bisa_dipilih(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'kopi   TUBRUK');
        $daftar = $this->produkImpor();

        // Tujuh baris: dua varian diwakili induknya dengan harga varian termurah.
        $this->assertEqualsCanonicalizing(['prd-001', 'prd-002', 'prd-003', 'prd-004', 'prd-005', 'prd-006', 'prd-007'], array_keys($daftar));
        $this->assertSame(['Susu Segar', 12000, 'SKU-006 · 2 varian'], [$daftar['prd-006']['nama'], $daftar['prd-006']['harga'], $daftar['prd-006']['sku']]);
        $this->assertSame('Lainnya', $daftar['prd-007']['kategori']);
        $this->assertSame('Nama sudah dipakai menu Ordexa', $daftar['prd-003']['alasan']);
        $this->assertNull($daftar['prd-001']['alasan']);

        // Dibuka langsung di browser diarahkan ke T-05 dengan modalnya.
        $this->get('/dashboard/menu/impor/produk')->assertRedirect('/dashboard/menu?impor=1');
        $this->get('/dashboard/menu?impor=1')->assertOk()->assertSee('Impor Menu dari Pawoon');
    }

    public function test_impor_membuat_menu_yang_langsung_terpetakan(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Lama', ['kategori' => 'KOPI']);
        $this->produkImpor();

        $this->impor(['prd-001', 'prd-007', 'prd-006'])->assertRedirect('/dashboard/menu')->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', '3 menu diimpor dari Pawoon');

        $kopi = $this->cariMenu($owner, 'Es Kopi Susu Aren');
        $this->assertSame([25000, 'KOPI', true, 'prd-001'], [$kopi->harga, $kopi->kategori, $kopi->tersedia, $kopi->pemetaan->id_produk_pos]);
        $this->assertTrue($kopi->sudahTerpetakan());
        $this->assertSame('Lainnya', $this->cariMenu($owner, 'Air Mineral')->kategori);
        $this->assertSame('prd-006', $this->pasangan($owner, 'Susu Segar'));

        $daftar = $this->produkImpor();
        $this->assertSame('Sudah jadi menu: Es Kopi Susu Aren', $daftar['prd-001']['alasan']);
        $this->impor(['prd-001'])->assertSessionHasErrors('produk');
        $this->assertSame(4, $this->jumlah($owner));
    }

    public function test_satu_pilihan_tidak_sah_membatalkan_semua(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Cafe Latte');
        $this->produkImpor();

        $this->impor(['prd-001', 'prd-002'])->assertRedirect('/dashboard/menu?impor=1')->assertSessionHasErrors('produk');
        $this->impor(['prd-001', 'tidak-ada'])->assertSessionHasErrors('produk');
        $this->impor(['prd-001', 'prd-001'])->assertSessionHasErrors();
        $this->impor([])->assertSessionHasErrors('produk');
        $this->assertSame(1, $this->jumlah($owner));
        $this->assertSame(0, $this->jumlah($owner, MenuPosMapping::class));
    }

    public function test_melebihi_kuota_ditolak_seluruhnya(): void
    {
        $owner = $this->owner('Starter');

        foreach (range(1, 18) as $i) {
            $this->menu($owner, "Menu {$i}");
        }

        $this->assertSame(2, $this->getJson('/dashboard/menu/impor/produk')->json('sisaKuota'));
        $this->impor(['prd-001', 'prd-002', 'prd-004'])->assertSessionHasErrors(['produk' => 'Pilihan melebihi sisa kuota menu (2 menu).']);
        $this->assertSame(18, $this->jumlah($owner));
        $this->impor(['prd-001', 'prd-002'])->assertSessionHasNoErrors();
        $this->assertSame(20, $this->jumlah($owner));
    }

    public function test_impor_ditolak_bila_pos_belum_terhubung(): void
    {
        $owner = $this->owner(pos: false);

        $this->getJson('/dashboard/menu/impor/produk')->assertStatus(409)->assertJsonPath('tautan', route('pos.index'));
        $this->impor(['prd-001'])->assertRedirect('/dashboard/pos')->assertSessionHas('toast.variant', 'warning');
        $this->assertSame(0, $this->jumlah($owner));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/products'));
    }

    public function test_galat_pawoon_tampil_tanpa_membocorkan_rahasia(): void
    {
        $this->owner();
        $this->pawoon('/products', fn () => Http::response(['message' => 'rusak '.self::TOKEN.' '.self::SECRET], 500));

        $balasan = $this->getJson('/dashboard/menu/impor/produk')->assertStatus(502);
        $this->assertNotNull($balasan->json('galat'));
        $this->assertSame([], $balasan->json('produk'));
        $this->assertTanpaRahasia($balasan->getContent());
        $this->assertTanpaRahasia($this->get('/dashboard/menu/impor/produk')->assertRedirect('/dashboard/menu?impor=1')->getContent());
    }
}
