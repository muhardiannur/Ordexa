<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\PosIntegration;
use App\Models\Subscription;
use App\Models\Tenant;

/** Sprint 3.1 dan 3.2: C-01, C-02, C-03, C-04, C-10. */
class CustomerMenuTest extends CustomerTestCase
{
    public function test_menu_hanya_menampilkan_yang_terpetakan_milik_toko_itu(): void
    {
        $this->menu($this->pemilik, 'Belum Terpetakan');
        [$lain] = $this->bukaToko('sari@contoh.test', 'mejadua');
        $this->menuTerpetakan($lain, 'Menu Tetangga', 15000);
        $this->perangkatBaru();

        $this->pindai()->assertOk()->assertSee('Kopi Susu')->assertSee('Meja 01')
            ->assertDontSee('Belum Terpetakan')->assertDontSee('Menu Tetangga');
    }

    public function test_qr_tidak_dikenal_dan_tanpa_meja(): void
    {
        $this->bukaToko('sari@contoh.test', 'mejadua');
        $this->perangkatBaru();

        // Meja toko lain tidak berlaku di toko ini.
        $this->get($this->url('/meja/mejadua'))->assertNotFound()->assertSee('QR tidak dikenali');
        // Kode yang salah ketik (ada tanda hubung atau titik) tetap mendapat C-10, bukan 404 umum.
        $this->get($this->url('/meja/meja-satu.'))->assertNotFound()->assertSee('QR tidak dikenali');
        $this->get('/usaha-tidak-ada/meja/mejasatu')->assertNotFound()->assertSee('QR tidak dikenali');
        $this->get($this->url())->assertNotFound()->assertSee('QR tidak dikenali');
    }

    public function test_alamat_salah_tetap_halaman_customer(): void
    {
        // Belum pernah memindai meja: tanpa tombol, dan tidak mengarah ke halaman situs.
        $this->get($this->url('/riwayat/ODX-9999'))->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')->assertSee('Pindai ulang kode QR')
            ->assertDontSee('Kembali ke Beranda')->assertDontSee('Kembali ke Menu');

        // Sesudah memindai, tombol kembali menuju menu meja itu.
        $this->pindai();
        $this->get($this->url('/riwayat/ODX-9999'))->assertNotFound()
            ->assertSee('Kembali ke Menu')->assertSee($this->url('/meja/mejasatu'));

        // Alamat di luar usaha tetap memakai halaman error biasa.
        $this->get('/dashboard-salah/apa')->assertNotFound()->assertSee('Kembali ke Beranda');
    }

    public function test_toko_tutup_menampilkan_jam_buka_kembali(): void
    {
        $this->travelTo(now()->setTime(5, 0));
        $this->aturJam($this->toko, '08:00', '22:00');

        $this->pindai()->assertOk()->assertSee('Sedang tutup')->assertSee('08.00')->assertDontSee('Kopi Susu');
        $this->tambah()->assertSessionHasErrors('keranjang');
    }

    public function test_jam_buka_lewat_tengah_malam(): void
    {
        $this->aturJam($this->toko, '18:00', '02:00');

        $this->travelTo(now()->setTime(1, 0));
        $this->pindai()->assertSee('Kopi Susu');

        $this->travelTo(now()->setTime(3, 0));
        $this->pindai()->assertSee('Sedang tutup');
    }

    public function test_toko_nonaktif_tanpa_menyebut_alasan(): void
    {
        $tanpaPos = function (): void {
            $this->sebagai($this->pemilik, fn () => PosIntegration::query()->delete());
        };
        $berakhir = function (): void {
            $this->sebagai($this->pemilik, fn () => Subscription::query()->update(['status' => 'berakhir']));
        };
        $ditangguhkan = function (): void {
            Tenant::query()->whereKey($this->toko->getKey())->update(['status' => 'ditangguhkan']);
        };
        $tanpaHariBuka = function (): void {
            $this->aturJam($this->toko, '08:00', '22:00', false);
        };

        foreach ([$tanpaHariBuka, $tanpaPos, $berakhir, $ditangguhkan] as $rusak) {
            $rusak();
            $this->pindai()->assertSee('Pemesanan belum tersedia')->assertDontSee('Kopi Susu');
            $this->aturJam($this->toko, '00:00', '00:00');
        }
    }

    public function test_harga_dari_pelanggan_diabaikan_dan_dihitung_dari_database(): void
    {
        $this->pindai();
        $this->tambah(jumlah: 2, ubah: ['harga' => 1, 'harga_satuan' => 1])->assertSessionHasNoErrors();
        $this->bayar('tunai', ['total_harga' => 1])->assertSessionHasNoErrors();

        $pesanan = $this->pesananTerakhir();
        $this->assertSame(40000, $pesanan->total_harga);
        $this->sebagai($this->pemilik, fn () => $this->assertSame(20000, (int) $pesanan->item()->first()->harga_satuan));
    }

    public function test_menu_yang_tidak_boleh_dipesan_ditolak(): void
    {
        $polos = $this->menu($this->pemilik, 'Belum Terpetakan');
        $habis = $this->menuTerpetakan($this->pemilik, 'Habis', 10000);
        $this->sebagai($this->pemilik, fn () => $habis->update(['tersedia' => false]));
        [$lain] = $this->bukaToko('sari@contoh.test', 'mejadua');
        $tetangga = $this->menuTerpetakan($lain, 'Menu Tetangga', 15000);
        $this->perangkatBaru();
        $this->pindai();

        foreach ([$polos, $habis, $tetangga] as $menu) {
            $this->tambah($menu)->assertSessionHasErrors('keranjang');
        }
        $this->tambah(jumlah: 100)->assertSessionHasErrors('jumlah');
        $this->tambah(ubah: ['catatan' => str_repeat('a', 101)])->assertSessionHasErrors('catatan');
    }

    public function test_grup_wajib_dan_tambahan_harga(): void
    {
        [$grup, $besar] = $this->sebagai($this->pemilik, function (): array {
            $grup = MenuOptionGroup::query()->create(['id_menu' => $this->kopi->id_menu, 'nama_grup' => 'Ukuran', 'wajib' => true, 'min_pilih' => 1, 'maks_pilih' => 1]);
            $besar = MenuOption::query()->create(['id_menu' => $this->kopi->id_menu, 'id_grup' => $grup->id_grup, 'nama_opsi' => 'Besar', 'tambahan_harga' => 5000]);

            return [$grup, $besar];
        });
        $this->pindai()->assertSee('Besar');

        $this->tambah()->assertSessionHasErrors('keranjang');
        $this->tambah(ubah: ['opsi' => [999999]])->assertSessionHasErrors('keranjang');
        $this->tambah(ubah: ['opsi' => [$grup->id_grup => $besar->id_opsi]])->assertSessionHasNoErrors();
        $this->bayar('tunai')->assertSessionHasNoErrors();

        $this->assertSame(25000, $this->pesananTerakhir()->total_harga);
        $this->sebagai($this->pemilik, fn () => $this->assertSame('Besar', $this->pesananTerakhir()->item()->first()->opsi_terpilih[0]['nama_opsi']));
    }

    public function test_ubah_gabung_dan_hapus_baris_keranjang(): void
    {
        $this->pindai();
        $this->tambah();
        $baris = fn (): array => $this->get($this->url('/keranjang'))->viewData('items');
        $kunci = $baris()[0]['kunci'];

        $this->patch($this->url("/keranjang/{$kunci}"), ['jumlah' => 3, 'catatan' => 'tanpa gula'])->assertRedirect($this->url('/keranjang'));
        // Item tanpa catatan tidak menimpa catatan baris yang sudah diubah.
        $this->tambah();
        $this->assertSame([['tanpa gula', 3], [null, 1]], array_map(fn (array $b): array => [$b['catatan'], $b['jumlah']], $baris()));

        $this->tambah(ubah: ['catatan' => 'tanpa gula']);
        $this->assertSame(4, $baris()[0]['jumlah']);

        $this->delete($this->url("/keranjang/{$kunci}"));
        $this->assertCount(1, $baris());
    }

    public function test_harga_berubah_menahan_pesanan_sampai_dilihat_lagi(): void
    {
        $this->pindai();
        $this->tambah();
        $this->sebagai($this->pemilik, fn () => $this->kopi->update(['harga' => 23000]));

        $this->bayar()->assertRedirect($this->url('/keranjang'))->assertSessionHasErrors('keranjang');
        $this->assertSame(0, $this->jumlahPesanan());

        $this->get($this->url('/keranjang'))->assertSee('Rp23.000');
        $this->bayar()->assertSessionHasNoErrors();
        $this->assertSame(23000, $this->pesananTerakhir()->total_harga);
    }

    // Halaman menu yang terbuka tahu harga berubah lewat penanda ini (KT-126).
    public function test_penanda_harga_menu_berubah_hanya_saat_harga_berubah(): void
    {
        $this->pindai()->assertSee('menu-versi');
        $versi = fn (): string => $this->getJson($this->url('/menu-versi'))->assertOk()->json('versi');

        $awal = $versi();
        $this->assertSame($awal, $versi());

        $this->sebagai($this->pemilik, fn () => $this->kopi->update(['harga' => 23000]));
        $this->assertNotSame($awal, $versi());
    }

    // Saklar Tersedia dan toko tutup juga mengubah penanda, di menu maupun di keranjang.
    public function test_penanda_berubah_saat_menu_habis_atau_toko_tutup(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        $this->aturJam($this->toko, '08:00', '22:00');
        $this->pindai();
        $this->tambah();
        $menu = fn (): string => $this->getJson($this->url('/menu-versi'))->json('versi');
        $keranjang = fn (): string => $this->getJson($this->url('/menu-versi?untuk=keranjang'))->json('versi');
        [$menuAwal, $keranjangAwal] = [$menu(), $keranjang()];
        $this->get($this->url('/keranjang'))->assertSee($keranjangAwal);
        $this->get($this->url('/checkout'))->assertSee($keranjangAwal);

        $this->sebagai($this->pemilik, fn () => $this->kopi->update(['tersedia' => false]));
        $this->assertNotSame($menuAwal, $menu());
        $this->assertNotSame($keranjangAwal, $keranjang());

        $this->sebagai($this->pemilik, fn () => $this->kopi->update(['tersedia' => true]));
        $this->assertSame([$menuAwal, $keranjangAwal], [$menu(), $keranjang()]);

        $this->travelTo(now()->setTime(23, 0));
        $this->assertNotSame($menuAwal, $menu());
        $this->assertNotSame($keranjangAwal, $keranjang());
        $this->get($this->url('/keranjang'))->assertSee('Sedang tutup, pesanan belum bisa dikirim.');
    }

    // Kotak status pesanan di C-01 ikut memicu muat ulang saat statusnya berganti, bukan karena waktu berjalan.
    public function test_penanda_menu_berubah_saat_status_pesanan_berganti(): void
    {
        $this->freezeTime();
        $this->pindai();
        $versi = fn (): string => $this->getJson($this->url('/menu-versi'))->json('versi');
        $kosong = $versi();

        $this->tambah();
        $this->bayar('tunai');
        $menunggu = $versi();
        $this->assertNotSame($kosong, $menunggu);

        $this->travel(2)->minutes();
        $this->assertSame($menunggu, $versi());

        $this->sebagai($this->pemilik, fn () => $this->pesananTerakhir()->update(['status_pesanan' => OrderStatus::Selesai]));
        $this->assertNotSame($menunggu, $versi());
    }

    public function test_checkout_wajib_email_dan_keranjang_berisi(): void
    {
        $this->pindai();
        $this->get($this->url('/checkout'))->assertRedirect($this->url('/keranjang'));
        $this->bayar()->assertSessionHasErrors('keranjang');
        $this->tambah();
        $this->get($this->url('/checkout'))->assertOk()->assertSee('Kopi Susu');
        $this->bayar(ubah: ['email' => ''])->assertSessionHasErrors('email');
        $this->bayar(ubah: ['email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->bayar('gopay')->assertSessionHasErrors('metode');
        $this->assertSame(0, $this->jumlahPesanan());
    }

    // Header C-01 dan nama meja tampil apa adanya, tanpa awalan "Meja" ganda.
    public function test_header_menu_menampilkan_meja_dan_jam_tutup(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        $this->aturJam($this->toko, '08:00', '22:00');

        $this->pindai()->assertSee('Meja 01 · Buka hingga 22.00')->assertDontSee('Meja Meja');
        $this->tambah();
        $this->get($this->url('/keranjang'))->assertSee('Meja 01');
        $this->get($this->url('/checkout'))->assertSee('Meja 01');
    }

    // Stepper di baris menu mengubah baris keranjang lalu kembali ke menu, bukan ke keranjang.
    public function test_stepper_di_menu_kembali_ke_menu(): void
    {
        $this->pindai();
        $this->tambah();
        $menu = $this->url('/meja/'.$this->meja->kode_qr);
        $baris = $this->pindai()->viewData('kategori')->flatten(1)->first();
        $this->assertSame(1, $baris['di_keranjang']);

        $this->patch($this->url('/keranjang/'.$baris['kunci_baris']), ['jumlah' => 3, 'dari' => 'menu'])->assertRedirect($menu);
        $this->assertSame(3, $this->pindai()->viewData('kategori')->flatten(1)->first()['di_keranjang']);
        $this->delete($this->url('/keranjang/'.$baris['kunci_baris']), ['dari' => 'menu'])->assertRedirect($menu);
        $this->assertSame(0, $this->pindai()->viewData('keranjang')['jumlah_item']);
    }

    // Alasan toko tidak menerima pesanan ikut tampil di keranjang saat membuka checkout.
    public function test_checkout_saat_tutup_kembali_dengan_alasan(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        $this->aturJam($this->toko, '08:00', '22:00');
        $this->pindai();
        $this->tambah();
        $this->travelTo(now()->setTime(23, 0));

        $this->get($this->url('/checkout'))->assertRedirect($this->url('/keranjang'))->assertSessionHasErrors('keranjang');
    }
}
