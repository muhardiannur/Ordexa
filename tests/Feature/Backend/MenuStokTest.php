<?php

namespace Tests\Feature\Backend;

use App\Jobs\SyncProductStockFromPos;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PosProduct;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/** KT-117: stok Pawoon menutup penjualan menu (Customer) dan mengunci saklar Tersedia (Owner). */
class MenuStokTest extends PosSyncTestCase
{
    // Atur stok produk POS milik menu kopi langsung di database.
    private function aturStok(int $stok, bool $membatasi = true): void
    {
        $this->sebagai($this->pemilik, fn () => PosProduct::query()->where('id_produk_pos', 'pos-'.$this->kopi->id_menu)
            ->update(['stok' => $stok, 'stok_membatasi' => $membatasi]));
    }

    private function kopiSegar(): Menu
    {
        return $this->sebagai($this->pemilik, fn () => Menu::query()->with('pemetaan.produk', 'grupOpsi')->findOrFail($this->kopi->id_menu));
    }

    // Produk Pawoon untuk menu kopi dengan stok tertentu.
    private function pawoonBerisiStok(int $qty, bool $dijual = true, bool $tolakSaatHabis = true): void
    {
        $this->pawoon('/products', fn (Request $r) => Http::response(['data' => [[
            'id' => 'pos-'.$this->kopi->id_menu, 'name' => 'Kopi Susu', 'price' => 20000, 'sellable' => $dijual,
            'stock_tracked' => true, 'is_sellable_by_stock' => $tolakSaatHabis, 'qty' => $qty,
        ]], 'meta' => ['count' => 1, 'total' => 1, 'page' => 1, 'per_page' => 25]]));
    }

    public function test_job_menyalin_stok_dari_pos(): void
    {
        $this->pawoonBerisiStok(3);
        SyncProductStockFromPos::dispatchSync((int) $this->toko->id_tenant);

        $produk = $this->sebagai($this->pemilik, fn () => PosProduct::query()->where('id_produk_pos', 'pos-'.$this->kopi->id_menu)->firstOrFail());
        $this->assertSame(3, $produk->stok);
        $this->assertTrue($produk->stok_membatasi);
        $this->assertFalse($this->kopiSegar()->stokHabis());
        $this->assertSame(3, $this->kopiSegar()->sisaStok());

        $this->pawoonBerisiStok(0, dijual: false);
        SyncProductStockFromPos::dispatchSync((int) $this->toko->id_tenant);

        $this->assertTrue($this->kopiSegar()->stokHabis());
    }

    // Harga diubah di Pawoon saat keranjang sudah terisi: sinkron otomatis menahan pembayaran (KT-126).
    public function test_harga_baru_dari_pos_terbawa_otomatis_dan_menahan_pesanan(): void
    {
        $this->pindai();
        $this->tambah();
        $this->pawoon('/products', fn () => Http::response(['data' => [[
            'id' => 'pos-'.$this->kopi->id_menu, 'name' => 'Kopi Susu', 'price' => 23000, 'sellable' => true,
        ]], 'meta' => ['count' => 1, 'total' => 1, 'page' => 1, 'per_page' => 25]]));

        SyncProductStockFromPos::dispatchSync((int) $this->toko->id_tenant);

        $this->assertSame(23000, $this->kopiSegar()->harga);
        $this->bayar()->assertSessionHasErrors('keranjang');
        $this->actingAs($this->pemilik)->get('/dashboard/menu')->assertSee('menu mengikuti harga baru dari Pawoon: Kopi Susu.');
    }

    public function test_stok_yang_dicatat_membatasi_walau_pos_masih_mengizinkan_dijual(): void
    {
        $this->pawoonBerisiStok(1, tolakSaatHabis: false);
        SyncProductStockFromPos::dispatchSync((int) $this->toko->id_tenant);

        $this->assertSame(1, $this->kopiSegar()->sisaStok());
        $this->pindai();
        $this->tambah(jumlah: 2)->assertSessionHasErrors(['keranjang' => 'Stok tinggal 1.']);
    }

    public function test_command_mengantrekan_tenant_yang_punya_menu_terpetakan(): void
    {
        Queue::fake(SyncProductStockFromPos::class);

        $this->artisan('ordexa:baca-stok-pos')->assertSuccessful();

        Queue::assertPushed(SyncProductStockFromPos::class, fn (SyncProductStockFromPos $j): bool => $j->idTenant === (int) $this->toko->id_tenant);
    }

    public function test_pesanan_terkirim_memicu_baca_stok_ulang(): void
    {
        Queue::fake(SyncProductStockFromPos::class);

        $this->pesan('tunai');

        Queue::assertPushed(SyncProductStockFromPos::class);
    }

    public function test_stok_yang_tidak_membatasi_penjualan_tidak_mengunci_menu(): void
    {
        $this->aturStok(0, membatasi: false);

        $this->assertFalse($this->kopiSegar()->stokHabis());
        $this->assertNull($this->kopiSegar()->sisaStok());
        $this->pindai();
        $this->tambah()->assertSessionHasNoErrors();
    }

    public function test_customer_tidak_bisa_memesan_menu_yang_stoknya_habis(): void
    {
        $this->aturStok(0);
        $this->pindai()->assertOk();

        $this->tambah()->assertSessionHasErrors(['keranjang' => 'Menu ini sedang habis.']);
    }

    public function test_jumlah_dibatasi_sisa_stok_termasuk_yang_sudah_di_keranjang(): void
    {
        $this->aturStok(2);
        $this->pindai();

        $this->tambah(jumlah: 3)->assertSessionHasErrors(['keranjang' => 'Stok tinggal 2.']);
        $this->tambah(jumlah: 2)->assertSessionHasNoErrors();
        $this->tambah(jumlah: 1)->assertSessionHasErrors(['keranjang' => 'Stok tinggal 2.']);
    }

    public function test_tambah_porsi_di_keranjang_dibatasi_sisa_stok(): void
    {
        $this->aturStok(3);
        $this->pindai();
        $this->tambah(jumlah: 2)->assertSessionHasNoErrors();
        $halaman = $this->get('/'.$this->toko->slug.'/keranjang')->assertOk()->assertDontSee('Stok tinggal 3');
        $kunci = $halaman->viewData('items')[0]['kunci'];
        $alamat = '/'.$this->toko->slug.'/keranjang/'.$kunci;

        // Melewati stok ditolak, jumlah di keranjang tidak berubah.
        $this->patch($alamat, ['jumlah' => 4])->assertSessionHasErrors(['keranjang' => 'Stok tinggal 3.']);
        $this->patch($alamat, ['jumlah' => 3])->assertSessionHasNoErrors();

        // Sudah mentok: keterangan stok tampil di keranjang.
        $isi = $this->get('/'.$this->toko->slug.'/keranjang')->assertOk()->assertSee('Stok tinggal 3')->viewData('items');
        $this->assertSame([3, 3], [$isi[0]['jumlah'], $isi[0]['maks']]);

        // Stok berkurang sesudahnya: mengurangi porsi tetap boleh.
        $this->aturStok(1);
        $this->patch($alamat, ['jumlah' => 2])->assertSessionHasNoErrors();
    }

    public function test_checkout_ditolak_bila_stok_habis_setelah_masuk_keranjang(): void
    {
        $this->aturStok(5);
        $this->pindai();
        $this->tambah(jumlah: 2)->assertSessionHasNoErrors();

        // Pesanan orang lain menghabiskan stok sebelum checkout.
        $this->aturStok(1);
        $this->bayar('tunai')->assertSessionHasErrors('keranjang');
        $this->assertNull($this->sebagai($this->pemilik, fn () => Order::query()->first()));
    }

    public function test_saklar_owner_terkunci_dan_pilihan_owner_tidak_berubah(): void
    {
        $this->aturStok(0);

        $this->actingAs($this->pemilik)->get('/dashboard/menu')->assertOk()->assertSee('stok habis di Pawoon');

        $this->actingAs($this->pemilik)->from('/dashboard/menu')->patch('/dashboard/menu/'.$this->kopi->id_menu.'/tersedia', ['tersedia' => '1'])
            ->assertSessionHas('toast.variant', 'error');
        $this->assertTrue($this->kopiSegar()->tersedia);

        // Stok terisi lagi: tampilan normal dan saklar bisa dipakai.
        $this->aturStok(4);
        $this->actingAs($this->pemilik)->get('/dashboard/menu')->assertOk()->assertDontSee('stok habis di Pawoon');
        $this->actingAs($this->pemilik)->from('/dashboard/menu')->patch('/dashboard/menu/'.$this->kopi->id_menu.'/tersedia', ['tersedia' => '0'])
            ->assertSessionHas('toast.variant', 'success');
        $this->assertFalse($this->kopiSegar()->tersedia);
    }

    public function test_filter_dan_hitungan_habis_ikut_stok(): void
    {
        $this->aturStok(0);

        $this->actingAs($this->pemilik)->get('/dashboard/menu?status=habis')->assertOk()->assertSee('Kopi Susu');
        $this->actingAs($this->pemilik)->get('/dashboard/menu?status=tersedia')->assertOk()->assertDontSee('Kopi Susu');
        $this->assertSame(1, $this->sebagai($this->pemilik, fn () => Menu::query()->habis()->count()));
    }

    public function test_sinkron_penuh_tidak_membuang_produk_yang_habis_stok(): void
    {
        // Pawoon menandai produk habis stok tidak dijual; pemetaannya tidak boleh putus.
        $this->pawoonBerisiStok(0, dijual: false);

        $this->actingAs($this->pemilik)->post('/dashboard/pos/pemetaan/produk');

        $produk = $this->sebagai($this->pemilik, fn () => PosProduct::query()->where('id_produk_pos', 'pos-'.$this->kopi->id_menu)->first());
        $this->assertNotNull($produk);
        $this->assertNull($produk->hilang_sejak);
        $this->assertSame(0, $produk->stok);
    }
}
