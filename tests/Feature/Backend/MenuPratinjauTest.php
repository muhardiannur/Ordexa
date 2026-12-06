<?php

namespace Tests\Feature\Backend;

use App\Models\MenuOptionGroup;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use Illuminate\Support\Facades\Http;

/** T-06 Data produk Pawoon tampil di form begitu dipilih, lalu disimpan sesuai isian form. */
class MenuPratinjauTest extends Sprint2TestCase
{
    // Owner dengan cache produk; prd-001 ditandai punya Opsi Tambahan dan deskripsi.
    private function siap(): User
    {
        $owner = $this->owner();
        $produk = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => $p['id'] === 'prd-001' ? array_merge($p, ['has_modifier' => true, 'description' => 'Dari Pawoon']) : $p);
        $this->pawoon('/products', fn () => Http::response(['data' => $produk->all(), 'meta' => ['total' => $produk->count()]]));
        $this->ambilProduk();

        return $owner;
    }

    private function isian(string $idProduk, array $ubah = []): array
    {
        return $ubah + ['nama_menu' => 'Kopi Uji', 'kategori' => 'Kopi', 'harga' => '1', 'deskripsi' => '', 'id_produk_pos' => $idProduk, 'grup' => ''];
    }

    private function grup(User $owner): array
    {
        return $this->sebagai($owner, fn () => MenuOptionGroup::query()->where('id_menu', $this->cariMenu($owner, 'Kopi Uji')->id_menu)->with('opsi')->orderBy('id_grup')->get()->all());
    }

    // Grup dari endpoint diubah ke bentuk isian form.
    private function isianGrup(array $g, array $ubah = []): array
    {
        return $ubah + [
            'asal' => 'pawoon', 'id_grup' => '', 'id_grup_pos' => $g['id_grup_pos'], 'nama_grup' => $g['nama_grup'], 'wajib' => $g['wajib'] ? 1 : 0,
            'opsi' => array_map(fn (array $o): array => ['id_opsi' => '', 'id_opsi_pos' => $o['id_opsi_pos'], 'nama_opsi' => $o['nama_opsi'], 'tambahan_harga' => $o['tambahan_harga']], $g['opsi']),
        ];
    }

    public function test_form_memuat_deskripsi_dan_grup_varian_tiap_produk(): void
    {
        $this->siap();

        $isi = $this->get('/dashboard/menu/baru')->assertOk()->viewData('isiProduk');

        $this->assertSame(['Dari Pawoon', true, null], [$isi['prd-001']['deskripsi'], $isi['prd-001']['adaOpsi'], $isi['prd-001']['varian']]);
        $this->assertSame(['Strawberry' => 0, 'Cokelat' => 1000], array_column($isi['prd-006']['varian']['opsi'], 'tambahan_harga', 'nama_opsi'));
        $this->assertFalse($isi['prd-006']['adaOpsi']);
    }

    public function test_opsi_produk_dibaca_dari_pawoon(): void
    {
        $this->siap();

        $balasan = $this->getJson('/dashboard/menu/produk-pos/prd-001')->assertOk();

        $this->assertSame(['grp-001', 'Add-Ons', false, 0, 2], array_values(array_diff_key($balasan->json('grup.0'), ['opsi' => 1])));
        $this->assertSame(['mod-001', 'mod-002'], array_column($balasan->json('grup.0.opsi'), 'id_opsi_pos'));
        $this->assertTanpaRahasia($balasan->getContent());
        $this->getJson('/dashboard/menu/produk-pos/tidak-ada')->assertNotFound();
        $this->assertSame([], $this->getJson('/dashboard/menu/produk-pos/prd-002')->assertOk()->json('grup'));
    }

    public function test_produk_dibaca_ulang_saat_dipilih(): void
    {
        $owner = $this->siap();
        $ubah = collect(PawoonFake::fixture('products')['data'])->map(fn (array $p): array => $p['id'] === 'prd-001'
            ? array_merge($p, ['description' => 'Baru di Pawoon', 'price' => 31000, 'image' => 'https://s3-ap-southeast-1.amazonaws.com/uji/baru.png'])
            : array_merge($p, ['price' => 99000]));
        $this->pawoon('/products', fn () => Http::response(['data' => $ubah->all(), 'meta' => ['total' => $ubah->count()]]));
        $lain = $this->produk($owner, 'prd-002')->harga;

        $info = $this->getJson('/dashboard/menu/produk-pos/prd-001')->assertOk()->json('info');

        $this->assertSame(['Baru di Pawoon', 31000, 'https://s3-ap-southeast-1.amazonaws.com/uji/baru.png'], [$info['deskripsi'], $info['harga'], $info['foto']]);
        $this->assertSame(31000, $this->produk($owner, 'prd-001')->harga);
        $this->assertSame($lain, $this->produk($owner, 'prd-002')->harga);
    }

    public function test_varian_baru_ikut_terbaca_saat_dipilih(): void
    {
        $this->siap();
        $varian = [...PawoonFake::fixture('product-variants')['data'], ['id' => 'var-003', 'name' => 'Susu Segar - Vanila', 'price' => 15000, 'sellable' => true]];
        $this->pawoon('/products/prd-006/variants', fn () => Http::response(['data' => $varian, 'meta' => ['total' => count($varian)]]));

        $info = $this->getJson('/dashboard/menu/produk-pos/prd-006')->assertOk()->json('info');

        $this->assertSame(['Strawberry' => 0, 'Cokelat' => 1000, 'Vanila' => 3000], array_column($info['varian']['opsi'], 'tambahan_harga', 'nama_opsi'));
    }

    public function test_produk_yang_tidak_dijual_lagi_ditandai(): void
    {
        $owner = $this->siap();
        $this->pawoon('/products', fn () => Http::response(['data' => [], 'meta' => ['total' => 0]]));

        $this->getJson('/dashboard/menu/produk-pos/prd-001')->assertOk()->assertJson(['info' => null]);

        $this->assertNotNull($this->produk($owner, 'prd-001')->hilang_sejak);
        $this->assertNull($this->produk($owner, 'prd-002')->hilang_sejak);
    }

    public function test_opsi_gagal_dibaca_dijawab_503(): void
    {
        $this->siap();
        $this->pawoon('/products/prd-001/modifier-groups', fn () => Http::response(['message' => 'rusak'], 500));

        $this->getJson('/dashboard/menu/produk-pos/prd-001')->assertStatus(503)->assertExactJson(['grup' => []]);
    }

    public function test_simpan_pratinjau_opsi_memakai_nomor_dan_harga_pawoon(): void
    {
        $owner = $this->siap();
        $g = $this->getJson('/dashboard/menu/produk-pos/prd-001')->json('grup.0');
        $isian = $this->isianGrup($g, ['nama_grup' => 'Tambahan']);
        // Harga dari browser diabaikan; opsi buatan sendiri tetap memakai isian.
        $isian['opsi'][0]['tambahan_harga'] = 9;
        $isian['opsi'][] = ['id_opsi' => '', 'nama_opsi' => 'Es', 'tambahan_harga' => 500];

        $this->post('/dashboard/menu', $this->isian('prd-001', ['grup' => [$isian], 'pratinjau_produk' => 'prd-001']))->assertSessionHasNoErrors();

        [$grup] = $this->grup($owner);
        $this->assertSame(['grp-001', 'Tambahan', false, 0, 2], [$grup->id_grup_pos, $grup->nama_grup, $grup->wajib, $grup->min_pilih, $grup->maks_pilih]);
        $this->assertSame([['mod-001', 1500], ['mod-002', 2000], [null, 500]], $grup->opsi->sortBy('id_opsi')->map(fn ($o): array => [$o->id_opsi_pos, $o->tambahan_harga])->values()->all());
        $this->assertCount(1, $this->grup($owner));
    }

    public function test_yang_dibuang_di_form_tidak_dimasukkan_lagi(): void
    {
        $owner = $this->siap();

        $this->post('/dashboard/menu', $this->isian('prd-001', ['pratinjau_produk' => 'prd-001']))->assertSessionHasNoErrors();

        $this->assertSame([], $this->grup($owner));
        $this->assertNull($this->cariMenu($owner, 'Kopi Uji')->deskripsi);
    }

    public function test_tanpa_pratinjau_lengkap_isian_kosong_dilengkapi(): void
    {
        $owner = $this->siap();

        $this->post('/dashboard/menu', $this->isian('prd-001'))->assertSessionHasNoErrors();

        $this->assertSame('Dari Pawoon', $this->cariMenu($owner, 'Kopi Uji')->deskripsi);
        $this->assertSame('grp-001', $this->grup($owner)[0]->id_grup_pos);
    }

    public function test_nama_di_pratinjau_varian_ikut_tersimpan_tanpa_grup_ganda(): void
    {
        $owner = $this->siap();
        $v = $this->get('/dashboard/menu/baru')->viewData('isiProduk')['prd-006']['varian'];
        $isian = [
            'asal' => 'varian', 'id_grup' => '', 'id_grup_pos' => 'prd-006', 'nama_grup' => 'Rasa', 'wajib' => 1,
            'opsi' => array_map(fn (array $o): array => ['id_opsi' => '', 'id_produk_pos' => $o['id_produk_pos'], 'nama_opsi' => 'Rasa '.$o['nama_opsi'], 'tambahan_harga' => 7], $v['opsi']),
        ];

        $this->post('/dashboard/menu', $this->isian('prd-006', ['grup' => [$isian], 'pratinjau_produk' => 'prd-006']))->assertSessionHasNoErrors();

        $this->assertCount(1, $this->grup($owner));
        [$grup] = $this->grup($owner);
        $this->assertSame(['Rasa', true], [$grup->nama_grup, $grup->dari_varian]);
        $this->assertSame(['Rasa Strawberry' => 0, 'Rasa Cokelat' => 1000], $grup->opsi->sortBy('id_opsi')->pluck('tambahan_harga', 'nama_opsi')->all());
        $this->assertSame(12000, $this->cariMenu($owner, 'Kopi Uji')->harga);
    }

    public function test_pratinjau_bertahan_sesudah_galat_validasi(): void
    {
        $this->siap();
        $g = $this->getJson('/dashboard/menu/produk-pos/prd-001')->json('grup.0');

        $this->from('/dashboard/menu/baru')->post('/dashboard/menu', $this->isian('prd-001', ['nama_menu' => '', 'grup' => [$this->isianGrup($g)], 'pratinjau_produk' => 'prd-001']))->assertSessionHasErrors('nama_menu');
        $isi = $this->get('/dashboard/menu/baru')->getContent();

        $this->assertStringContainsString('grp-001', $isi);
        $this->assertStringContainsString('mod-002', $isi);
    }
}
