<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\MenuPosMapping;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** T-05 Manajemen Menu dan T-06 Form Item Menu. */
class MenuTest extends Sprint2TestCase
{
    private function isian(array $ubah = []): array
    {
        return $ubah + ['nama_menu' => 'Es Kopi Susu', 'kategori' => 'Kopi', 'harga' => '25.000', 'tersedia' => '1'];
    }

    private function tambah(array $ubah = [])
    {
        return $this->from('/dashboard/menu/baru')->post('/dashboard/menu', $this->isian($ubah));
    }

    private function jumlah(User $owner, string $model = Menu::class): int
    {
        return $this->sebagai($owner, fn () => $model::query()->count());
    }

    public function test_tambah_menu_lengkap_dengan_opsi_foto_dan_pemetaan(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();

        $this->tambah([
            'deskripsi' => 'Gula aren asli',
            'foto' => UploadedFile::fake()->image('Foto Saya.png'),
            'id_produk_pos' => 'prd-001',
            'grup' => [
                ['nama_grup' => 'Ukuran', 'wajib' => '1', 'opsi' => [['nama_opsi' => 'Reguler', 'tambahan_harga' => ''], ['nama_opsi' => 'Besar', 'tambahan_harga' => 'Rp5.000']]],
                ['nama_grup' => 'Topping', 'wajib' => '0', 'opsi' => [['nama_opsi' => 'Boba', 'tambahan_harga' => '3000'], ['nama_opsi' => 'Jelly', 'tambahan_harga' => '2000'], ['nama_opsi' => '', 'tambahan_harga' => '']]],
                ['nama_grup' => '', 'wajib' => '0', 'opsi' => [['nama_opsi' => '', 'tambahan_harga' => '']]],
            ],
        ])->assertRedirect('/dashboard/menu')->assertSessionHasNoErrors()->assertSessionHas('toast.message', 'Es Kopi Susu berhasil ditambahkan');

        $menu = $this->cariMenu($owner, 'Es Kopi Susu');
        $this->assertSame(25000, $menu->harga);
        $this->assertSame('prd-001', $menu->pemetaan->id_produk_pos);
        $this->assertStringStartsWith('menu/', $menu->foto);
        $this->assertStringNotContainsString('Foto Saya', $menu->foto);
        Storage::disk('public')->assertExists($menu->foto);

        $this->assertCount(2, $menu->grupOpsi);
        [$ukuran, $topping] = [$menu->grupOpsi[0], $menu->grupOpsi[1]];
        $this->assertSame([true, 1, 1], [$ukuran->wajib, $ukuran->min_pilih, $ukuran->maks_pilih]);
        $this->assertSame([false, 0, 2], [$topping->wajib, $topping->min_pilih, $topping->maks_pilih]);
        $this->assertSame([0, 5000], $ukuran->opsi->pluck('tambahan_harga')->all());

        // Halaman daftar dan form bisa dirender.
        $this->get('/dashboard/menu')->assertOk()->assertSee('Es Kopi Susu')->assertSee('Terhubung');
        $this->get("/dashboard/menu/{$menu->id_menu}/ubah")->assertOk()->assertViewHas('produkTerpilih', 'prd-001')->assertSee('Boba');
        $this->get('/dashboard/menu/baru')->assertOk()->assertViewHas('menu', null);
    }

    public function test_ubah_menjaga_nomor_opsi_menghapus_yang_dibuang_dan_isian_yang_tidak_dikirim(): void
    {
        $owner = $this->owner();
        $this->tambah(['deskripsi' => 'Awal', 'foto' => UploadedFile::fake()->image('a.png'), 'grup' => [
            ['nama_grup' => 'Ukuran', 'wajib' => '1', 'opsi' => [['nama_opsi' => 'Reguler', 'tambahan_harga' => '0'], ['nama_opsi' => 'Besar', 'tambahan_harga' => '5000']]],
            ['nama_grup' => 'Topping', 'wajib' => '0', 'opsi' => [['nama_opsi' => 'Boba', 'tambahan_harga' => '3000']]],
        ]]);
        $menu = $this->cariMenu($owner, 'Es Kopi Susu');
        $grup = $menu->grupOpsi[0];
        $opsi = $grup->opsi[1];

        // Tanpa grup, deskripsi, dan foto: semuanya tetap.
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian(['harga' => '26000']))->assertSessionHasNoErrors();
        $tetap = $this->cariMenu($owner, 'Es Kopi Susu');
        $this->assertSame([26000, 'Awal', $menu->foto], [$tetap->harga, $tetap->deskripsi, $tetap->foto]);
        $this->assertCount(2, $tetap->grupOpsi);

        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian([
            'deskripsi' => '',
            'foto' => UploadedFile::fake()->image('b.jpg'),
            'grup' => [['id_grup' => $grup->id_grup, 'nama_grup' => 'Gelas', 'wajib' => '1', 'opsi' => [['id_opsi' => $opsi->id_opsi, 'nama_opsi' => 'Jumbo', 'tambahan_harga' => '7000']]]],
        ]))->assertSessionHasNoErrors()->assertSessionHas('toast.message', 'Perubahan Es Kopi Susu disimpan');

        $baru = $this->cariMenu($owner, 'Es Kopi Susu');
        $this->assertNull($baru->deskripsi);
        $this->assertSame([$grup->id_grup, 'Gelas'], [$baru->grupOpsi[0]->id_grup, $baru->grupOpsi[0]->nama_grup]);
        $this->assertSame([$opsi->id_opsi], $baru->grupOpsi[0]->opsi->pluck('id_opsi')->all());
        $this->assertSame(1, $this->jumlah($owner, MenuOptionGroup::class));
        $this->assertSame(1, $this->jumlah($owner, MenuOption::class));
        Storage::disk('public')->assertMissing($menu->foto);
        Storage::disk('public')->assertExists($baru->foto);

        // Isian grup kosong berarti semua opsi dibuang.
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian(['grup' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->jumlah($owner, MenuOptionGroup::class));
    }

    public function test_isian_tidak_sah_ditolak_tanpa_menyimpan_apa_pun(): void
    {
        $owner = $this->owner();
        $asli = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($asli, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->tambah(['nama_menu' => '', 'kategori' => '', 'harga' => '0'])->assertSessionHasErrors(['nama_menu', 'kategori', 'harga']);
        $this->tambah(['harga' => '12,5'])->assertSessionHasErrors('harga');
        $this->tambah(['harga' => '-100'])->assertSessionHasErrors('harga');
        $this->tambah(['foto' => new UploadedFile($asli, 'palsu.png', 'image/png', null, true)])->assertSessionHasErrors('foto');
        $this->tambah(['foto' => UploadedFile::fake()->image('besar.png')->size(3000)])->assertSessionHasErrors('foto');
        $this->tambah(['grup' => [['nama_grup' => 'Ukuran', 'wajib' => '1', 'opsi' => []]]])->assertSessionHasErrors('grup.0.opsi');
        $this->tambah(['grup' => [['nama_grup' => '', 'wajib' => '1', 'opsi' => [['nama_opsi' => 'A', 'tambahan_harga' => '0']]]]])->assertSessionHasErrors('grup.0.nama_grup');
        // Pemetaan gagal membatalkan seluruh penyimpanan, termasuk foto.
        $this->tambah(['id_produk_pos' => 'tidak-ada', 'foto' => UploadedFile::fake()->image('c.png')])->assertSessionHasErrors('id_produk_pos');

        $this->assertSame(0, $this->jumlah($owner));
        $this->assertSame([], Storage::disk('public')->allFiles());
        // Form tetap bisa dirender sesudah galat grup.
        $this->get('/dashboard/menu/baru')->assertOk();
    }

    public function test_satu_produk_hanya_untuk_satu_menu_dan_bisa_dilepas(): void
    {
        $owner = $this->owner();
        $this->ambilProduk();
        $this->tambah(['id_produk_pos' => 'prd-001'])->assertSessionHasNoErrors();

        $this->tambah(['nama_menu' => 'Kembar', 'id_produk_pos' => 'prd-001'])->assertSessionHasErrors(['id_produk_pos' => 'Produk ini sudah dipakai menu Es Kopi Susu.']);
        $this->assertNull($this->cariMenu($owner, 'Kembar'));

        $menu = $this->cariMenu($owner, 'Es Kopi Susu');
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian(['id_produk_pos' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->jumlah($owner, MenuPosMapping::class));
    }

    public function test_kuota_paket_menolak_tambah_tetapi_tidak_menghalangi_ubah(): void
    {
        $owner = $this->owner('Starter', pos: false);

        foreach (range(1, 19) as $i) {
            $this->menu($owner, "Menu {$i}", ['tersedia' => $i > 3]);
        }

        $this->tambah(['nama_menu' => 'Ke-20'])->assertSessionHasNoErrors();
        $this->tambah(['nama_menu' => 'Ke-21'])->assertSessionHasErrors('kuota');
        $this->assertSame(20, $this->jumlah($owner));
        $this->get('/dashboard/menu')->assertOk()->assertViewHas('sisaKuota', 0)->assertViewHas('totalHabis', 3);

        $menu = $this->cariMenu($owner, 'Ke-20');
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian(['nama_menu' => 'Ke-20 baru']))->assertSessionHasNoErrors();
    }

    public function test_daftar_disaring_sebelum_dipaginasi_dan_banner_belum_dipetakan(): void
    {
        $owner = $this->owner(pos: false);
        $this->tuntaskanSetup($owner);
        $this->get('/dashboard/menu')->assertOk()->assertSee('Belum ada menu')->assertSee('Hubungkan POS Kasir')->assertDontSee('Impor dari Pawoon');

        foreach (range(1, 8) as $i) {
            $this->menu($owner, "Kopi {$i}");
        }

        $this->menu($owner, 'Roti 100%', ['kategori' => 'Makanan', 'tersedia' => false]);

        $satu = $this->get('/dashboard/menu')->assertOk();
        $this->assertCount(7, $satu->viewData('menu'));
        $this->assertSame(9, $satu->viewData('menu')->total());
        $this->assertSame('9 menu belum terhubung ke produk POS. Menu ini belum tampil ke pelanggan sampai terhubung.', $this->banners($satu)[0]['message']);

        $this->assertSame(8, $this->get('/dashboard/menu?q=KOPI&page=2')->viewData('menu')->total());
        $this->assertSame(1, $this->get('/dashboard/menu?status=habis')->viewData('menu')->total());
        $this->assertSame(1, $this->get('/dashboard/menu?kategori=Makanan')->viewData('menu')->total());
        // Persen dan garis bawah dicari sebagai huruf biasa.
        $this->assertSame(1, $this->get('/dashboard/menu?q=100%25')->viewData('menu')->total());
        $this->assertSame(0, $this->get('/dashboard/menu?q=_')->viewData('menu')->total());
        $this->get('/dashboard/menu?q=tidakada')->assertOk()->assertSee('Tidak ada menu yang cocok');
        $this->get('/dashboard/menu?page=9')->assertRedirect('/dashboard/menu?page=2');
        $this->get('/dashboard/menu?status[]=x&q[]=y')->assertStatus(200);
    }

    public function test_kategori_beda_huruf_besar_memakai_ejaan_yang_ada(): void
    {
        $owner = $this->owner(pos: false);
        $this->menu($owner, 'Lama', ['kategori' => 'Minuman Dingin']);
        $this->tambah(['kategori' => 'minuman dingin']);

        $this->assertSame('Minuman Dingin', $this->cariMenu($owner, 'Es Kopi Susu')->kategori);
    }

    public function test_saklar_tersedia_dan_hapus_menu(): void
    {
        $owner = $this->owner(pos: false);
        $this->tambah(['foto' => UploadedFile::fake()->image('a.png')]);
        $menu = $this->cariMenu($owner, 'Es Kopi Susu');
        $pesanan = $this->sebagai($owner, function () use ($menu) {
            $pesanan = Order::query()->create(['nomor_meja' => 'Meja 01', 'kode_pesanan' => 'ODX-0001', 'status_pesanan' => 'selesai', 'email_customer' => 'a@contoh.test', 'total_harga' => 25000, 'waktu_dibuat' => now()]);
            $pesanan->item()->create(['id_menu' => $menu->id_menu, 'nama_menu' => $menu->nama_menu, 'jumlah' => 1, 'harga_satuan' => 25000]);

            return $pesanan;
        });

        $url = "/dashboard/menu/{$menu->id_menu}/tersedia";
        $this->patch($url, ['tersedia' => '0'])->assertSessionHas('toast.message', 'Es Kopi Susu ditandai habis');
        $this->patch($url, ['tersedia' => '0']);
        $this->assertFalse($this->cariMenu($owner, 'Es Kopi Susu')->tersedia);
        $this->patch($url, [])->assertSessionHasErrors('tersedia');
        $this->patch($url, ['tersedia' => '1'])->assertSessionHas('toast.message', 'Es Kopi Susu tersedia lagi');

        $this->delete("/dashboard/menu/{$menu->id_menu}")->assertSessionHas('toast.message', 'Es Kopi Susu dihapus dari menu');
        $this->assertSame(0, $this->jumlah($owner));
        Storage::disk('public')->assertMissing($menu->foto);
        $item = $this->sebagai($owner, fn () => $pesanan->item()->first());
        $this->assertSame(['Es Kopi Susu', null], [$item->nama_menu, $item->id_menu]);
    }

    public function test_menu_tenant_lain_tidak_bisa_dilihat_diubah_atau_dihapus(): void
    {
        $lain = $this->owner(email: 'lain@contoh.test', pos: false);
        $menu = $this->menu($lain, 'Rahasia Tetangga');
        $saya = $this->owner(pos: false);

        $this->get('/dashboard/menu')->assertOk()->assertDontSee('Rahasia Tetangga');
        $this->get("/dashboard/menu/{$menu->id_menu}/ubah")->assertNotFound();
        $this->put("/dashboard/menu/{$menu->id_menu}", $this->isian())->assertNotFound();
        $this->patch("/dashboard/menu/{$menu->id_menu}/tersedia", ['tersedia' => '0'])->assertNotFound();
        $this->delete("/dashboard/menu/{$menu->id_menu}")->assertNotFound();
        $this->assertTrue($this->cariMenu($lain, 'Rahasia Tetangga')->tersedia);
        $this->assertSame(0, $this->jumlah($saya));
    }

    public function test_nomor_grup_dan_opsi_milik_tenant_lain_tidak_disentuh(): void
    {
        $lain = $this->owner(email: 'lain@contoh.test', pos: false);
        $this->tambah(['nama_menu' => 'Punya Lain', 'grup' => [['nama_grup' => 'Asli', 'wajib' => '1', 'opsi' => [['nama_opsi' => 'Tetap', 'tambahan_harga' => '0']]]]]);
        $grup = $this->cariMenu($lain, 'Punya Lain')->grupOpsi[0];

        $saya = $this->owner(pos: false);
        $this->tambah(['grup' => [['id_grup' => $grup->id_grup, 'nama_grup' => 'Bajakan', 'wajib' => '0', 'opsi' => [['id_opsi' => $grup->opsi[0]->id_opsi, 'nama_opsi' => 'Ganti', 'tambahan_harga' => '1']]]]])
            ->assertSessionHasNoErrors();

        $asli = $this->cariMenu($lain, 'Punya Lain')->grupOpsi[0];
        $this->assertSame(['Asli', 'Tetap'], [$asli->nama_grup, $asli->opsi[0]->nama_opsi]);
        $this->assertNotSame($grup->id_grup, $this->cariMenu($saya, 'Es Kopi Susu')->grupOpsi[0]->id_grup);
    }
}
