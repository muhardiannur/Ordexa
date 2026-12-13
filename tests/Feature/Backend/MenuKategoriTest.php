<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\User;

/** T-05 modal Kelola Kategori: tambah, ubah nama, hapus, dan isolasi tenant. */
class MenuKategoriTest extends Sprint2TestCase
{
    // Semua nama kategori tenant, urut sesuai daftar di modal.
    private function nama(User $owner): array
    {
        return $this->sebagai($owner, fn () => MenuCategory::query()->orderBy('nama')->pluck('nama')->all());
    }

    private function kategori(User $owner, string $nama): MenuCategory
    {
        return $this->sebagai($owner, fn () => MenuCategory::query()->where('nama', $nama)->firstOrFail());
    }

    public function test_kategori_menu_otomatis_terdaftar(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano', ['kategori' => 'Kopi']);
        $this->menu($owner, 'Latte', ['kategori' => 'kopi']);

        $this->assertSame(['Kopi'], $this->nama($owner));
    }

    // Akun baru tanpa menu tetap bisa membuat kategori, lalu memilihnya saat menambah menu.
    public function test_kategori_bisa_dibuat_sebelum_ada_menu(): void
    {
        $this->owner();

        $this->get('/dashboard/menu')->assertSee('Belum ada menu')->assertSee('Kelola Kategori');
        $this->post('/dashboard/menu/kategori', ['nama' => 'Kopi', '_buka' => 'tambah'])->assertRedirect('/dashboard/menu');
        $this->get('/dashboard/menu/baru')->assertSee('<option value="Kopi"', false)->assertDontSee('Buat lewat Kelola Kategori.');
    }

    public function test_tambah_kategori_tampil_di_modal_dan_dropdown_form(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');

        $this->post('/dashboard/menu/kategori', ['nama' => '  Dessert  ', '_buka' => 'tambah'])
            ->assertRedirect('/dashboard/menu')->assertSessionHas('toast.message', 'Kategori Dessert ditambahkan.');

        $this->assertSame(['Dessert', 'Kopi'], $this->nama($owner));
        $this->get('/dashboard/menu')->assertSee('Kelola Kategori')->assertSee('0 menu')->assertSee('Dessert');
        $this->get('/dashboard/menu/baru')->assertSee('Dessert');
    }

    public function test_tambah_ditolak_bila_kosong_terlalu_panjang_atau_sudah_ada(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');

        $this->from('/dashboard/menu')->post('/dashboard/menu/kategori', ['nama' => '   '])->assertSessionHasErrors(['nama' => 'Nama kategori wajib diisi.']);
        $this->post('/dashboard/menu/kategori', ['nama' => str_repeat('a', 101)])->assertSessionHasErrors(['nama' => 'Nama kategori maksimal 100 karakter.']);
        $this->post('/dashboard/menu/kategori', ['nama' => 'KOPI'])->assertSessionHasErrors(['nama' => 'Kategori KOPI sudah ada.']);

        $this->assertSame(['Kopi'], $this->nama($owner));
    }

    public function test_ubah_nama_memindahkan_semua_menunya(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano', ['kategori' => 'Minumam']);
        $this->menu($owner, 'Teh', ['kategori' => 'Minumam']);
        $this->menu($owner, 'Roti', ['kategori' => 'Camilan']);

        $this->put('/dashboard/menu/kategori/'.$this->kategori($owner, 'Minumam')->id_kategori, ['nama' => 'Minuman'])
            ->assertRedirect('/dashboard/menu')->assertSessionHas('toast.message', 'Kategori diubah. 2 menu dipindahkan.');

        $this->assertSame(['Camilan', 'Minuman'], $this->nama($owner));
        $this->assertSame('Minuman', $this->cariMenu($owner, 'Teh')->kategori);
        $this->assertSame('Camilan', $this->cariMenu($owner, 'Roti')->kategori);
    }

    public function test_ubah_nama_ke_kategori_yang_sudah_ada_ditolak_tanpa_menggabungkan(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano', ['kategori' => 'Kopi']);
        $this->menu($owner, 'Teh', ['kategori' => 'Teh Tarik']);

        $this->from('/dashboard/menu')->put('/dashboard/menu/kategori/'.$this->kategori($owner, 'Teh Tarik')->id_kategori, ['nama' => 'kopi'])
            ->assertSessionHasErrors(['nama' => 'Kategori Kopi sudah ada.']);

        $this->assertSame(['Kopi', 'Teh Tarik'], $this->nama($owner));
        $this->assertSame('Teh Tarik', $this->cariMenu($owner, 'Teh')->kategori);
    }

    public function test_ubah_huruf_besar_kecil_nama_sendiri_boleh(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano', ['kategori' => 'kopi']);

        $this->put('/dashboard/menu/kategori/'.$this->kategori($owner, 'kopi')->id_kategori, ['nama' => 'Kopi'])->assertSessionHasNoErrors();

        $this->assertSame(['Kopi'], $this->nama($owner));
        $this->assertSame('Kopi', $this->cariMenu($owner, 'Americano')->kategori);
    }

    public function test_ubah_nama_ditolak_bila_kosong(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');

        $this->from('/dashboard/menu')->put('/dashboard/menu/kategori/'.$this->kategori($owner, 'Kopi')->id_kategori, ['nama' => ''])
            ->assertSessionHasErrors(['nama' => 'Nama kategori wajib diisi.']);
        $this->assertSame('Kopi', $this->cariMenu($owner, 'Americano')->kategori);
    }

    public function test_hapus_hanya_untuk_kategori_tanpa_menu(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');
        $this->post('/dashboard/menu/kategori', ['nama' => 'Dessert']);

        $this->from('/dashboard/menu')->delete('/dashboard/menu/kategori/'.$this->kategori($owner, 'Kopi')->id_kategori)
            ->assertSessionHasErrors(['kategori' => 'Pindahkan dulu menu di kategori ini sebelum menghapusnya.']);
        $this->delete('/dashboard/menu/kategori/'.$this->kategori($owner, 'Dessert')->id_kategori)
            ->assertSessionHas('toast.message', 'Kategori Dessert dihapus.');

        $this->assertSame(['Kopi'], $this->nama($owner));
    }

    public function test_kategori_tenant_lain_tidak_bisa_diubah_atau_dihapus(): void
    {
        $lain = $this->owner('Basic', 'lain@contoh.test');
        $this->menu($lain, 'Es Teh', ['kategori' => 'Minuman']);
        $idLain = $this->kategori($lain, 'Minuman')->id_kategori;

        $saya = $this->owner();
        $this->menu($saya, 'Americano');

        $this->put("/dashboard/menu/kategori/{$idLain}", ['nama' => 'Dicuri'])->assertNotFound();
        $this->delete("/dashboard/menu/kategori/{$idLain}")->assertNotFound();
        $this->assertSame(['Minuman'], $this->nama($lain));
        $this->assertSame(['Kopi'], $this->nama($saya));
    }

    public function test_form_menu_memakai_ejaan_kategori_kosong_yang_sudah_ada(): void
    {
        $owner = $this->owner();
        $this->post('/dashboard/menu/kategori', ['nama' => 'Dessert']);

        $this->from('/dashboard/menu/baru')->post('/dashboard/menu', ['nama_menu' => 'Puding', 'kategori' => 'dessert', 'harga' => '10.000', 'tersedia' => '1']);

        $this->assertSame('Dessert', $this->cariMenu($owner, 'Puding')->kategori);
        $this->assertSame(['Dessert'], $this->nama($owner));
    }

    public function test_menu_tidak_berubah_jumlahnya_saat_kategori_dikelola(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');
        $this->post('/dashboard/menu/kategori', ['nama' => 'Dessert']);

        $this->assertSame(1, $this->sebagai($owner, fn () => Menu::query()->count()));
    }

    // Isi 30 kategori lewat modal untuk menguji batas jumlah.
    private function penuhkan(int $jumlah = 30): void
    {
        for ($i = 1; $i <= $jumlah; $i++) {
            $this->post('/dashboard/menu/kategori', ['nama' => "Kategori {$i}"])->assertSessionHasNoErrors();
        }
    }

    public function test_tambah_ditolak_bila_sudah_30_kategori_dan_tombol_mati(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');
        // Kategori Kopi dari menu sudah satu, jadi 29 tambahan menggenapi 30.
        $this->penuhkan(29);

        $this->from('/dashboard/menu')->post('/dashboard/menu/kategori', ['nama' => 'Kategori 31'])
            ->assertSessionHasErrors(['nama' => 'Batas 30 kategori sudah tercapai. Hapus kategori yang tidak dipakai untuk menambah.']);
        $this->assertCount(30, $this->nama($owner));
        $this->get('/dashboard/menu')->assertSee('Batas 30 kategori sudah tercapai.');
    }

    public function test_form_menu_menolak_kategori_baru_saat_batas_tercapai_tetapi_kategori_ada_boleh(): void
    {
        $owner = $this->owner();
        $this->penuhkan();

        $this->from('/dashboard/menu/baru')->post('/dashboard/menu', ['nama_menu' => 'Puding', 'kategori' => 'Baru Sekali', 'harga' => '10.000', 'tersedia' => '1'])
            ->assertSessionHasErrors('kategori');
        $this->assertNull($this->cariMenu($owner, 'Puding'));

        $this->from('/dashboard/menu/baru')->post('/dashboard/menu', ['nama_menu' => 'Puding', 'kategori' => 'kategori 3', 'harga' => '10.000', 'tersedia' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Kategori 3', $this->cariMenu($owner, 'Puding')->kategori);
    }

    // Tombol pensil harus punya perilaku klik yang valid; sintaks Blade mentah di atribut komponen membuatnya mati.
    public function test_modal_tidak_membawa_sintaks_blade_mentah(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano', ['kategori' => "Es 'Kopi'"]);

        $html = $this->get('/dashboard/menu')->getContent();

        $this->assertStringNotContainsString('@js(', $html);
        $this->assertStringNotContainsString('{{', $html);
        $id = $this->kategori($owner, "Es 'Kopi'")->id_kategori;
        $this->assertStringContainsString("x-on:click=\"mulai('{$id}')\"", $html);
    }

    // Form menu hanya memilih kategori dari daftar; kategori baru dibuat lewat Kelola Kategori.
    public function test_form_menu_hanya_memilih_kategori_dari_daftar(): void
    {
        $owner = $this->owner();
        $this->menu($owner, 'Americano');

        $html = $this->get('/dashboard/menu/baru')->assertOk()->getContent();

        $this->assertStringNotContainsString('+ Tambah Kategori', $html);
        $this->assertStringNotContainsString('tambah-kategori', $html);
        $this->assertStringNotContainsString('id="kategori-baru"', $html);
        $this->assertStringNotContainsString('@js(', $html);

        // Atribut x-data tidak boleh terpotong (misalnya oleh kutip ganda di komentar JS), kalau tidak kodenya bocor jadi teks halaman.
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        foreach (iterator_to_array($dom->getElementsByTagName('script')) as $script) {
            $script->parentNode->removeChild($script);
        }
        $teks = (string) $dom->getElementsByTagName('body')->item(0)?->textContent;
        $this->assertStringNotContainsString('segarkanKategori', $teks);
        $this->assertStringNotContainsString('pilihKategori', $teks);
    }
}
