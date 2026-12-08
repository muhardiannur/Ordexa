<?php

namespace Tests\Feature\Backend;

use App\Models\MenuPosMapping;
use App\Models\PosProduct;
use App\Models\User;
use App\Services\Menu\PencocokMenu;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** T-14 Pemetaan Menu dan pencocokan nama otomatis. */
class PosMappingTest extends Sprint2TestCase
{
    private function simpan(array $pemetaan)
    {
        return $this->from('/dashboard/pos/pemetaan')->put('/dashboard/pos/pemetaan', ['pemetaan' => $pemetaan]);
    }

    private function jumlahPasangan(User $owner): int
    {
        return $this->sebagai($owner, fn () => MenuPosMapping::query()->count());
    }

    // Pawoon hanya mengirim produk dengan id berikut.
    private function pawoonHanya(array $id): void
    {
        $data = array_values(array_filter(PawoonFake::fixture('products')['data'], fn ($p) => in_array($p['id'], $id, true)));
        $this->pawoon('/products', fn () => Http::response(['data' => $data, 'meta' => ['total' => count($data)]]));
    }

    public function test_pencocok_nama_hanya_mengusulkan_yang_meyakinkan(): void
    {
        $cocok = fn (string $produk, string $menu) => (new PencocokMenu)->cocokkan(['p' => $produk], [1 => $menu]) === ['p' => 1];

        $this->assertTrue($cocok('Es Kopi Susu Aren', 'es kopi susu aren'));
        // Kata tambahan berarti menu lain, jadi dibiarkan untuk dipilih Owner.
        $this->assertFalse($cocok('Americano Latte', 'Americano'));
        $this->assertFalse($cocok('Nasi Goreng Seafood', 'Nasi Goreng'));
        $this->assertFalse($cocok('Cafe Latte', 'Latte'));
        $this->assertTrue($cocok('Cappuccino', 'Cappucino'));
        // Huruf kembar yang hilang dimaafkan walau katanya pendek; huruf lain yang beda tidak.
        $this->assertTrue($cocok('Aren Latte', 'Aren Late'));
        $this->assertFalse($cocok('Nasi Ayam', 'Nasi Asam'));
        $this->assertFalse($cocok('Es Teh', 'Es Tea'));
        $this->assertFalse($cocok('Nasi Goreng Ayam', 'Nasi Goreng Sapi'));
        $this->assertFalse($cocok('Kopi Susu L', 'Kopi Susu M'));
        $this->assertFalse($cocok('Paket Hemat1', 'Paket Hemat2'));
        $this->assertFalse($cocok('Es Kopi Susu Aren', 'Kopi'));
        $this->assertFalse($cocok('Air Mineral', 'Es Teh'));
        // Dua calon yang sama kuat dibiarkan kosong.
        $this->assertSame([], (new PencocokMenu)->cocokkan(['a' => 'Teh Manis', 'b' => 'Teh Manis'], [1 => 'Teh Manis']));
        // Yang nilainya paling tinggi didahulukan.
        $this->assertSame(['b' => 1], (new PencocokMenu)->cocokkan(['a' => 'Late', 'b' => 'Latte'], [1 => 'Latte']));
    }

    public function test_keadaan_awal_lalu_ambil_produk(): void
    {
        $owner = $this->owner(pos: false);
        $this->get('/dashboard/pos/pemetaan')->assertOk()->assertViewHas('adaProduk', false)->assertSee('Impor produk dari POS dulu');
        $this->post('/dashboard/pos/pemetaan/produk')->assertRedirect('/dashboard/pos')->assertSessionHas('toast.variant', 'warning');

        $this->sambungkanPos($owner);
        $this->tuntaskanSetup($owner);
        $this->flushSession();
        // Menyimpan pengaturan belum mengisi cache; tombol impor yang mengisinya, tanpa toast.
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionMissing('toast')->assertSessionHas('baru_diimpor');
        $this->get('/dashboard/pos/pemetaan')->assertOk()->assertViewHas('adaProduk', true)->assertViewHas('totalProduk', 7)->assertSee('Belum ada menu di Ordexa');

        $this->menu($owner, 'Latte');
        $halaman = $this->get('/dashboard/pos/pemetaan')->assertOk();
        $this->assertCount(7, $halaman->viewData('produk'));
        $this->assertSame(7, $halaman->viewData('produk')->total());
        $this->assertSame('1 menu Ordexa belum punya produk POS: Latte. Menu ini belum tampil ke pelanggan sampai terhubung.', $this->banners($halaman)[0]['message']);
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.message', 'Daftar produk Pawoon diperbarui')->assertSessionMissing('baru_diimpor');
    }

    public function test_cocokkan_otomatis_hanya_mengusulkan_tanpa_menyimpan(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        // Dua nama bersalah ketik dan satu sama persis.
        $latte = $this->menu($owner, 'Cafe Late');
        $kentang = $this->menu($owner, 'Kentang Goreng Trufle');
        $tubruk = $this->menu($owner, 'Kopi Tubruk');

        $this->assertSame(
            ['prd-002' => $latte->id_menu, 'prd-003' => $tubruk->id_menu, 'prd-005' => $kentang->id_menu],
            collect($this->postJson('/dashboard/pos/pemetaan/cocokkan')->assertOk()->json('usulan'))->sortKeys()->all(),
        );
        // Pilihan bernama beda dipertahankan; yang bernama sama persis dikembalikan ke produknya.
        $usulan = $this->postJson('/dashboard/pos/pemetaan/cocokkan', ['pemetaan' => ['prd-002' => $latte->id_menu, 'prd-001' => $tubruk->id_menu]])->json('usulan');
        $this->assertSame(['prd-001' => null, 'prd-003' => $tubruk->id_menu, 'prd-005' => $kentang->id_menu], collect($usulan)->sortKeys()->all());
        $this->assertSame(0, $this->jumlahPasangan($owner));

        // Tanpa JavaScript: usulan terpilih di form, termasuk yang di halaman lain.
        $this->followingRedirects()->post('/dashboard/pos/pemetaan/cocokkan')->assertOk()
            ->assertViewHas('usulan', fn (array $u) => count($u) === 3)
            ->assertViewHas('banners', fn (array $b) => collect($b)->contains(fn ($x) => ($x['jenis'] ?? null) === 'success'))
            ->assertSee('3 menu Ordexa dicocokkan otomatis')
            ->assertDontSee('menu berhasil dicocokkan');
        $this->assertSame(0, $this->jumlahPasangan($owner));
    }

    public function test_cocokkan_otomatis_membetulkan_pasangan_yang_tertukar(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $latte = $this->menu($owner, 'Cafe Latte');
        $tubruk = $this->menu($owner, 'Kopi Tubruk');
        $this->simpan(['prd-002' => $tubruk->id_menu, 'prd-003' => $latte->id_menu])->assertSessionHasNoErrors();

        // Semua menu sudah terhubung tetapi salah, tombolnya tetap bisa dipakai.
        $usulan = $this->postJson('/dashboard/pos/pemetaan/cocokkan')->json('usulan');
        $this->assertSame(['prd-002' => $latte->id_menu, 'prd-003' => $tubruk->id_menu], collect($usulan)->sortKeys()->all());
        $this->simpan($usulan)->assertSessionHasNoErrors();
        $this->assertSame(
            ['prd-002' => $latte->id_menu, 'prd-003' => $tubruk->id_menu],
            $this->sebagai($owner, fn () => MenuPosMapping::query()->orderBy('id_produk_pos')->pluck('id_menu', 'id_produk_pos')->all()),
        );

        // Pilihan salah yang belum disimpan cukup dikembalikan ke data tersimpan.
        $usulan = $this->postJson('/dashboard/pos/pemetaan/cocokkan', ['pemetaan' => ['prd-002' => null, 'prd-007' => $latte->id_menu]])->json('usulan');
        $this->assertSame(['prd-002' => $latte->id_menu, 'prd-007' => null], collect($usulan)->sortKeys()->all());
        // Sudah sesuai, tetapi masih banyak produk tanpa menu: toast biru menyebut jumlahnya saja.
        $this->flushSession();
        $this->post('/dashboard/pos/pemetaan/cocokkan')->assertSessionMissing('usulan')
            ->assertSessionHas('toast.variant', 'info')
            ->assertSessionHas('toast.message', 'Semua menu Ordexa sudah terhubung. 5 produk Pawoon belum ada di menu.');
        // Masih ada menu tanpa padanan: toast biru.
        $this->menu($owner, 'Menu Tanpa Padanan');
        $this->flushSession();
        $this->post('/dashboard/pos/pemetaan/cocokkan')->assertSessionHas('toast.variant', 'info')->assertSessionMissing('usulan');
    }

    public function test_toast_tanpa_perubahan_memperhitungkan_produk_yang_tersisa(): void
    {
        $owner = $this->owner();
        $this->pawoonHanya(['prd-001', 'prd-002']);
        $this->ambilProduk();
        $nama = $this->sebagai($owner, fn () => PosProduct::query()->orderBy('id_produk_pos')->pluck('nama')->all());
        $a = $this->menu($owner, $nama[0]);
        $this->simpan(['prd-001' => $a->id_menu])->assertSessionHasNoErrors();

        // Satu produk belum punya menu: toast biru menyebut namanya.
        $this->flushSession();
        $this->post('/dashboard/pos/pemetaan/cocokkan')->assertSessionHas('toast.variant', 'info')
            ->assertSessionHas('toast.message', "Semua menu Ordexa sudah terhubung. 1 produk Pawoon belum ada di menu: {$nama[1]}.");

        // Semua menu dan semua produk terhubung: toast hijau.
        $b = $this->menu($owner, $nama[1]);
        $this->simpan(['prd-002' => $b->id_menu])->assertSessionHasNoErrors();
        $this->flushSession();
        $this->post('/dashboard/pos/pemetaan/cocokkan')->assertSessionHas('toast.variant', 'success')
            ->assertSessionHas('toast.message', 'Semua menu sudah terhubung');
    }

    public function test_selaraskan_membiarkan_nama_kembar_dan_pilihan_bernama_beda(): void
    {
        $pencocok = new PencocokMenu;

        // Dua produk bernama sama: pilihan yang ada tidak diutak-atik.
        $this->assertSame(['a' => null, 'b' => 1], $pencocok->selaraskan(['a' => 'Teh Manis', 'b' => 'Teh Manis'], [1 => 'Teh Manis'], ['b' => 1]));
        // Pasangan manual bernama beda bertahan bila tidak ada nama yang sama persis.
        $this->assertSame(['a' => 1], $pencocok->selaraskan(['a' => 'Kopi Tubruk Rimbun'], [1 => 'Kopi Hitam'], ['a' => 1]));
        // Produk yang menunya diambil boleh mendapat menu mirip yang masih kosong.
        $this->assertSame(['a' => 1, 'b' => 2], $pencocok->selaraskan(['a' => 'Latte', 'b' => 'Cafe Late'], [1 => 'Latte', 2 => 'Cafe Latte'], ['b' => 1]));
    }

    public function test_simpan_pemetaan_satu_banding_satu_dan_semua_atau_tidak(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $a = $this->menu($owner, 'A')->id_menu;
        $b = $this->menu($owner, 'B')->id_menu;

        $this->simpan(['prd-001' => $a, 'prd-002' => $b, 'prd-003' => ''])->assertSessionHasNoErrors()
            ->assertSessionHas('toast.message', 'Pemetaan menu berhasil disimpan');
        $this->assertSame(['prd-001', 'prd-002'], [$this->pasangan($owner, 'A'), $this->pasangan($owner, 'B')]);
        $this->get('/dashboard/pos/pemetaan')->assertViewHas('menuTerhubung', 2);

        // Tukar pasangan dalam satu simpan.
        $this->simpan(['prd-001' => $b, 'prd-002' => $a])->assertSessionHasNoErrors();
        $this->assertSame(['prd-002', 'prd-001'], [$this->pasangan($owner, 'A'), $this->pasangan($owner, 'B')]);

        $this->simpan(['prd-003' => $a, 'prd-004' => $a])->assertSessionHasErrors('pemetaan');
        $this->simpan(['prd-003' => $a])->assertSessionHasErrors('pemetaan');
        $this->simpan(['tidak-ada' => $a])->assertSessionHasErrors('pemetaan');
        $this->simpan(['prd-003' => 999999])->assertSessionHasErrors('pemetaan');
        $this->simpan([])->assertSessionHasErrors('pemetaan');
        $this->assertSame(2, $this->jumlahPasangan($owner));

        // Melepas pasangan.
        $this->simpan(['prd-002' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->pasangan($owner, 'A'));
    }

    public function test_produk_hilang_ditandai_pemetaan_disimpan_dan_bisa_diambil_alih(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $a = $this->menu($owner, 'A')->id_menu;
        $b = $this->menu($owner, 'B')->id_menu;
        $this->simpan(['prd-001' => $a, 'prd-002' => $b]);

        $this->pawoonHanya(['prd-002', 'prd-003']);
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHasNoErrors();

        $this->assertNotNull($this->produk($owner, 'prd-001')->hilang_sejak);
        $this->assertSame('prd-001', $this->pasangan($owner, 'A'));
        $this->assertFalse($this->cariMenu($owner, 'A')->sudahTerpetakan());
        $halaman = $this->get('/dashboard/pos/pemetaan')->assertOk()->assertViewHas('menuTerhubung', 1)->assertSee('Tidak ada di POS');
        $this->assertEqualsCanonicalizing(['prd-001', 'prd-002', 'prd-003'], $halaman->viewData('produk')->pluck('id_produk_pos')->all());
        // B yang masih terhubung berada paling bawah.
        $this->assertSame('prd-002', $halaman->viewData('produk')->last()['id_produk_pos']);
        $this->assertStringContainsString('1 menu belum terhubung', collect($this->banners($this->get('/dashboard/menu')))->first()['message']);

        // Menyimpan ulang halaman dengan pasangan lama tetap boleh.
        $this->simpan(['prd-001' => $a, 'prd-002' => $b])->assertSessionHasNoErrors();
        // Produk hilang tidak boleh dipasangkan ke menu lain.
        $c = $this->menu($owner, 'C')->id_menu;
        $this->simpan(['prd-001' => $c])->assertSessionHasErrors('pemetaan');
        // Menu A dipindahkan ke produk yang ada tanpa melepas yang hilang dulu.
        $this->simpan(['prd-003' => $a])->assertSessionHasNoErrors();
        $this->assertSame('prd-003', $this->pasangan($owner, 'A'));

        // Produk muncul lagi: tanda hilang dilepas.
        $this->pawoon('/products', null);
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertNull($this->produk($owner, 'prd-001')->hilang_sejak);
    }

    // Pawoon mengirim produk SKU-001 dengan id baru, produk lain tetap.
    private function pawoonGantiId(string $idBaru, ?string $sku = 'SKU-001'): void
    {
        $data = array_map(fn ($p) => $p['id'] === 'prd-001' ? [...$p, 'id' => $idBaru, 'sku' => $sku, 'price' => 1200] : $p, PawoonFake::fixture('products')['data']);
        $this->pawoon('/products', fn () => Http::response(['data' => $data, 'meta' => ['total' => count($data)]]));
    }

    // KT-22: produk yang diedit di Pawoon mendapat id baru, pemetaan ikut pindah lewat SKU.
    public function test_pemetaan_pindah_ke_produk_baru_dengan_sku_sama(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-001' => $this->menu($owner, 'A')->id_menu]);

        $this->pawoonGantiId('prd-baru');
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHasNoErrors();

        $this->assertNotNull($this->produk($owner, 'prd-001')->hilang_sejak);
        $this->assertSame('prd-baru', $this->pasangan($owner, 'A'));
        $this->assertSame(1, $this->jumlahPasangan($owner));
        // Pengganti yang sudah terhubung bukan produk baru, jadi tidak diumumkan.
        $this->assertFalse($this->produk($owner, 'prd-baru')->produk_baru);
        $this->assertStringNotContainsString('produk baru ditemukan', json_encode($this->banners($this->get('/dashboard/pos/pemetaan'))));
    }

    // Produk baru muncul lebih dulu, produk lama baru hilang pada pembaruan berikutnya.
    public function test_pemetaan_pindah_walau_produk_baru_muncul_lebih_dulu(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-001' => $this->menu($owner, 'A')->id_menu]);

        $semua = PawoonFake::fixture('products')['data'];
        $lama = $semua[0];
        $this->pawoon('/products', fn () => Http::response(['data' => [...$semua, [...$lama, 'id' => 'prd-baru']], 'meta' => ['total' => count($semua) + 1]]));
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertSame('prd-001', $this->pasangan($owner, 'A'));

        $this->pawoonGantiId('prd-baru');
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertSame('prd-baru', $this->pasangan($owner, 'A'));
    }

    // Produk bervarian yang berganti id: grup Varian menu ikut mengikuti produk baru.
    public function test_pemetaan_produk_bervarian_pindah_beserta_grup_variannya(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-006' => $this->menu($owner, 'Susu')->id_menu]);
        $this->assertSame('prd-006', $this->cariMenu($owner, 'Susu')->grupOpsi->first()->id_grup_pos);

        $data = array_map(fn ($p) => $p['id'] === 'prd-006' ? [...$p, 'id' => 'prd-006b'] : $p, PawoonFake::fixture('products')['data']);
        $varianBaru = array_map(fn ($v) => [...$v, 'id' => $v['id'].'b'], PawoonFake::fixture('product-variants')['data']);
        $this->pawoon('/products', fn () => Http::response(['data' => $data, 'meta' => ['total' => count($data)]]));
        $this->pawoon('/products/prd-006b/variants', fn () => Http::response(['data' => $varianBaru, 'meta' => ['total' => count($varianBaru)]]));
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHasNoErrors();

        $menu = $this->cariMenu($owner, 'Susu');
        $this->assertSame('prd-006b', $menu->pemetaan->id_produk_pos);
        // Hanya satu grup Varian, milik produk baru, berisi varian baru.
        $this->assertCount(1, $menu->grupOpsi);
        $this->assertSame('prd-006b', $menu->grupOpsi->first()->id_grup_pos);
        $this->assertContains('var-001b', $menu->grupOpsi->first()->opsi->pluck('id_produk_pos')->all());
    }

    // Pawoon memberi id dan SKU baru sekaligus; nama yang sama menjadi satu-satunya petunjuk.
    public function test_pemetaan_pindah_lewat_nama_bila_sku_ikut_berganti(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-001' => $this->menu($owner, 'A')->id_menu]);

        $this->pawoonGantiId('prd-baru', 'SKU-BARU');
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHasNoErrors();

        $this->assertSame('prd-baru', $this->pasangan($owner, 'A'));
        $this->assertFalse($this->produk($owner, 'prd-baru')->produk_baru);
    }

    public function test_pemetaan_tidak_pindah_bila_nama_dan_sku_berbeda_atau_kembar(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-001' => $this->menu($owner, 'A')->id_menu]);
        $semua = PawoonFake::fixture('products')['data'];
        $tanpa = array_values(array_filter($semua, fn ($p) => $p['id'] !== 'prd-001'));

        // Nama dan SKU sama-sama berbeda: bisa jadi produk lain, jadi dibiarkan putus.
        $beda = [...$semua[0], 'id' => 'prd-lain', 'sku' => 'SKU-LAIN', 'name' => 'Produk Lain'];
        $this->pawoon('/products', fn () => Http::response(['data' => [...$tanpa, $beda], 'meta' => ['total' => count($tanpa) + 1]]));
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertSame('prd-001', $this->pasangan($owner, 'A'));

        // Dua produk yang ada memakai nama itu: tidak bisa dipastikan.
        $kembar = [[...$semua[0], 'id' => 'prd-k1', 'sku' => 'K1'], [...$semua[0], 'id' => 'prd-k2', 'sku' => 'K2']];
        $this->pawoon('/products', fn () => Http::response(['data' => [...$tanpa, ...$kembar], 'meta' => ['total' => count($tanpa) + 2]]));
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertSame('prd-001', $this->pasangan($owner, 'A'));

        // SKU kembar di antara produk yang ada, nama berbeda: tetap putus.
        $skuKembar = [...$semua[0], 'id' => 'prd-s1', 'name' => 'Nama Satu'];
        $skuKembar2 = [...$semua[0], 'id' => 'prd-s2', 'name' => 'Nama Dua'];
        $this->pawoon('/products', fn () => Http::response(['data' => [...$tanpa, $skuKembar, $skuKembar2], 'meta' => ['total' => count($tanpa) + 2]]));
        $this->post('/dashboard/pos/pemetaan/produk');
        $this->assertSame('prd-001', $this->pasangan($owner, 'A'));
    }

    // Pawoon membalas berhasil tetapi tanpa produk: bukan alasan menyembunyikan semua menu dari pelanggan.
    public function test_daftar_produk_kosong_dari_pawoon_tidak_mengubah_cache(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-001' => $this->menu($owner, 'A')->id_menu]);

        $this->pawoon('/products', fn () => Http::response(['data' => [], 'meta' => ['total' => 0]]));
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'error')
            ->assertSessionHas('toast.message', fn ($pesan) => str_contains($pesan, 'tidak mengirim satu pun produk'));

        $this->assertNull($this->produk($owner, 'prd-001')->hilang_sejak);
        $this->assertTrue($this->cariMenu($owner, 'A')->sudahTerpetakan());
    }

    // Nama grup dan pilihan varian yang diubah Owner ikut ke grup baru saat produk induk berganti id.
    public function test_nama_varian_buatan_owner_dibawa_saat_induk_berganti_id(): void
    {
        $owner = $this->owner();
        $this->tuntaskanSetup($owner);
        $this->ambilProduk();
        $this->simpan(['prd-006' => $this->menu($owner, 'Susu')->id_menu]);

        $this->sebagai($owner, function () {
            $grup = \App\Models\MenuOptionGroup::query()->where('dari_varian', true)->firstOrFail();
            $grup->update(['nama_grup' => 'Rasa']);
            $grup->opsi()->whereHas('produkVarian', fn ($q) => $q->where('id_produk_pos', 'var-001'))->update(['nama_opsi' => 'Coklat Pekat']);
        });

        $data = array_map(fn ($p) => $p['id'] === 'prd-006' ? [...$p, 'id' => 'prd-006b', 'sku' => 'SKU-006B'] : $p, PawoonFake::fixture('products')['data']);
        $varianBaru = array_map(fn ($v) => [...$v, 'id' => $v['id'].'b'], PawoonFake::fixture('product-variants')['data']);
        $this->pawoon('/products', fn () => Http::response(['data' => $data, 'meta' => ['total' => count($data)]]));
        $this->pawoon('/products/prd-006b/variants', fn () => Http::response(['data' => $varianBaru, 'meta' => ['total' => count($varianBaru)]]));
        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHasNoErrors();

        $grup = $this->cariMenu($owner, 'Susu')->grupOpsi->first();
        $this->assertSame('prd-006b', $grup->id_grup_pos);
        $this->assertSame('Rasa', $grup->nama_grup);
        $this->assertContains('Coklat Pekat', $grup->opsi->pluck('nama_opsi')->all());
    }

    public function test_produk_baru_ditandai_dan_diumumkan(): void
    {
        $owner = $this->owner();
        $this->pawoonHanya(['prd-001']);
        $this->ambilProduk();
        $this->menu($owner, 'Apa Saja');
        $this->pawoonHanya(['prd-001', 'prd-004']);

        $this->followingRedirects()->post('/dashboard/pos/pemetaan/produk')->assertOk()
            ->assertSee('1 produk baru ditemukan di Pawoon: Croissant Butter.');
        $this->assertTrue($this->produk($owner, 'prd-004')->produk_baru);
        $this->assertFalse($this->produk($owner, 'prd-001')->produk_baru);
    }

    public function test_galat_pawoon_saat_memperbarui_menjaga_cache(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $this->pawoon('/products/prd-006/variants', fn () => Http::response(['message' => 'rusak'], 500));

        $this->post('/dashboard/pos/pemetaan/produk')->assertSessionHas('toast.variant', 'error');
        $this->assertNull($this->produk($owner, 'var-001')->hilang_sejak);
        $this->assertNull($this->produk($owner, 'prd-001')->hilang_sejak);
    }

    public function test_ganti_outlet_memperbarui_cache_atau_menandai_semua_hilang(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $outletKedua = PawoonFake::fixture('outlets')['data'][1]['id'];

        $this->pawoonHanya(['prd-004']);
        $this->sambungkanPos($owner, ['id_outlet' => $outletKedua]);
        $this->assertNull($this->produk($owner, 'prd-004')->hilang_sejak);
        $this->assertNotNull($this->produk($owner, 'prd-001')->hilang_sejak);

        // Kembali ke outlet pertama saat daftar produk gagal dibaca: cache outlet lain tidak dipercaya.
        $this->pawoon('/products', fn () => Http::response(['message' => 'rusak'], 500));
        $this->sambungkanPos($owner);
        $this->assertNotNull($this->produk($owner, 'prd-004')->hilang_sejak);
    }

    public function test_pemetaan_tenant_lain_tidak_terjangkau(): void
    {
        $lain = $this->owner(email: 'lain@contoh.test');
        $this->ambilProduk();
        $punyaLain = $this->menu($lain, 'Rahasia Tetangga')->id_menu;
        $this->simpan(['prd-001' => $punyaLain]);

        $saya = $this->owner();
        $this->ambilProduk();
        $this->menu($saya, 'Punya Saya');

        $this->get('/dashboard/pos/pemetaan')->assertOk()->assertDontSee('Rahasia Tetangga')->assertViewHas('menuTerhubung', 0);
        $this->simpan(['prd-002' => $punyaLain])->assertSessionHasErrors('pemetaan');
        // Produk dengan id sama milik tenant sendiri; pasangan tetangga tidak ikut terlepas.
        $this->simpan(['prd-001' => ''])->assertSessionHasNoErrors();
        $this->assertSame('prd-001', $this->pasangan($lain, 'Rahasia Tetangga'));
        $this->assertSame(0, $this->jumlahPasangan($saya));
    }
}
