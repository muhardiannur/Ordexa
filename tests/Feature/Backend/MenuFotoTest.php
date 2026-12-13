<?php

namespace Tests\Feature\Backend;

use App\Jobs\LengkapiFotoMenu;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/** MNU-7 foto dan deskripsi produk Pawoon. */
class MenuFotoTest extends Sprint2TestCase
{
    private const FOTO = 'https://s3-ap-southeast-1.amazonaws.com/uji/kopi.png';

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    // Produk tiruan dengan deskripsi dan foto sesuai isian per id.
    private function produkBerisi(array $isian): void
    {
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => array_merge($p, $isian[$p['id']] ?? []));
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));
    }

    private function muatDanImpor(array $id): void
    {
        $this->getJson('/dashboard/menu/impor/produk')->assertOk();
        $this->post('/dashboard/menu/impor', ['produk' => $id])->assertSessionHasNoErrors();
    }

    public function test_impor_membawa_deskripsi_dan_salinan_foto(): void
    {
        Storage::fake('public');
        Http::fake([self::FOTO => Http::response(base64_decode(self::PNG))]);
        $owner = $this->owner();
        $this->produkBerisi(['prd-001' => ['description' => ' <b>Kopi susu</b> gula aren. ', 'image' => self::FOTO], 'prd-002' => ['description' => 'null', 'image' => 'null']]);

        $this->muatDanImpor(['prd-001', 'prd-002']);

        $kopi = $this->cariMenu($owner, 'Es Kopi Susu Aren');
        $this->assertSame('Kopi susu gula aren.', $kopi->deskripsi);
        $this->assertStringEndsWith('.png', $kopi->foto);
        Storage::disk('public')->assertExists($kopi->foto);
        $latte = $this->cariMenu($owner, 'Cafe Latte');
        $this->assertSame([null, null], [$latte->deskripsi, $latte->foto]);
    }

    public function test_foto_yang_tidak_kebagian_waktu_diteruskan_di_latar(): void
    {
        Storage::fake('public');
        Queue::fake([LengkapiFotoMenu::class]);
        Http::fake([self::FOTO => Http::response(base64_decode(self::PNG))]);
        // Batas nol: tidak ada foto yang sempat diunduh di dalam permintaan impor.
        config(['pawoon.batas_lengkapi_detik' => 0]);
        $owner = $this->owner();
        $this->produkBerisi(['prd-001' => ['image' => self::FOTO], 'prd-002' => ['image' => self::FOTO]]);

        $this->muatDanImpor(['prd-001', 'prd-002']);

        $this->assertNull($this->cariMenu($owner, 'Cafe Latte')->foto);
        $job = Queue::pushed(LengkapiFotoMenu::class)->sole();
        $this->assertCount(2, $job->idMenu);

        // Job dijalankan seperti oleh worker.
        $this->sebagai($owner, fn () => app()->call([$job, 'handle']));

        $this->assertNotNull($this->cariMenu($owner, 'Es Kopi Susu Aren')->foto);
        $this->assertNotNull($this->cariMenu($owner, 'Cafe Latte')->foto);
        $this->assertCount(2, Storage::disk('public')->allFiles('menu'));
    }

    public function test_perbarui_produk_hanya_mengisi_yang_kosong(): void
    {
        Storage::fake('public');
        Http::fake([self::FOTO => Http::response(base64_decode(self::PNG))]);
        $owner = $this->owner();
        $this->muatDanImpor(['prd-001', 'prd-002']);
        $this->sebagai($owner, fn () => $this->cariMenu($owner, 'Cafe Latte')->update(['deskripsi' => 'Tulisan sendiri', 'foto' => 'menu/sendiri.jpg']));

        $isi = ['description' => 'Dari Pawoon', 'image' => self::FOTO];
        $this->produkBerisi(['prd-001' => $isi, 'prd-002' => $isi]);
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'success');

        $kopi = $this->cariMenu($owner, 'Es Kopi Susu Aren');
        $this->assertSame('Dari Pawoon', $kopi->deskripsi);
        $this->assertNotNull($kopi->foto);
        $latte = $this->cariMenu($owner, 'Cafe Latte');
        $this->assertSame(['Tulisan sendiri', 'menu/sendiri.jpg'], [$latte->deskripsi, $latte->foto]);
        $this->assertCount(1, Storage::disk('public')->allFiles('menu'));
    }

    public function test_foto_bermasalah_tidak_menggagalkan_impor(): void
    {
        Storage::fake('public');
        $bukanGambar = 'https://s3-ap-southeast-1.amazonaws.com/uji/halaman.png';
        $asing = 'https://jahat.contoh.test/foto.png';
        Http::fake([$bukanGambar => Http::response('<html></html>'), $asing => Http::response(base64_decode(self::PNG))]);
        $owner = $this->owner();
        $this->produkBerisi(['prd-001' => ['image' => $bukanGambar], 'prd-002' => ['image' => $asing]]);

        $this->muatDanImpor(['prd-001', 'prd-002']);

        $this->assertNull($this->cariMenu($owner, 'Es Kopi Susu Aren')->foto);
        $this->assertNull($this->cariMenu($owner, 'Cafe Latte')->foto);
        $this->assertSame([], Storage::disk('public')->allFiles('menu'));
        Http::assertNotSent(fn ($request) => $request->url() === $asing);
    }
}
