<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\PesananLunas;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Services\Midtrans\MidtransFake;
use Illuminate\Support\Facades\Event;

/** Sprint 3.3: C-05, C-06, C-08, webhook pesanan, dan batal otomatis. */
class CustomerPaymentTest extends CustomerTestCase
{
    private function bayarUrl(string $sisa): string
    {
        return $this->url('/bayar/'.$this->pesananTerakhir()->kode_pesanan.$sisa);
    }

    private function statusPesanan(): OrderStatus
    {
        return $this->pesananTerakhir()->status_pesanan;
    }

    public function test_qris_tampil_lalu_lunas_hanya_dari_webhook(): void
    {
        Event::fake([PesananLunas::class]);
        $this->pesan();
        $payment = $this->terakhir();

        $this->assertStringStartsWith('PSN-', $payment->referensi_gateway);
        $this->assertSame(20000, $payment->jumlah);
        $this->get($this->bayarUrl('/qris'))->assertOk()->assertSee('Rp20.000');
        $this->get($this->bayarUrl('/qris/unduh'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($this->bayarUrl('/qris/status'))->assertExactJson(['status' => 'menunggu', 'tujuan' => null]);

        // Midtrans sudah lunas tetapi notifikasi belum datang: tetap menunggu.
        MidtransFake::set($payment->referensi_gateway, 'settlement', $payment->jumlah);
        $this->get($this->bayarUrl('/qris/status'))->assertJson(['status' => 'menunggu']);

        $this->notifikasi($payment)->assertOk();
        $this->notifikasi($payment)->assertOk();

        $this->assertSame(OrderStatus::PesananDiterima, $this->statusPesanan());
        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);
        Event::assertDispatchedTimes(PesananLunas::class, 1);
        $this->get($this->bayarUrl('/qris'))->assertRedirect($this->url('/pesanan/'.$this->pesananTerakhir()->kode_pesanan));
        $this->get($this->bayarUrl('/qris/status'))->assertJson(['status' => 'dibayar']);
        // Pesanan lunas tidak bisa dibatalkan atau diubah ke tunai.
        $this->post($this->bayarUrl('/batal'));
        $this->post($this->bayarUrl('/kasir'));
        $this->assertSame(OrderStatus::PesananDiterima, $this->statusPesanan());
    }

    public function test_bayar_di_kasir(): void
    {
        $this->pesan('tunai');

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->statusPesanan());
        $this->assertSame(PaymentMethod::Tunai, $this->terakhir()->metode);
        $this->get($this->bayarUrl('/kasir'))->assertOk()->assertSee('Tunjukkan kode ini ke kasir');
        // Tunai hanya dibatalkan kasir dan tidak kena batal otomatis.
        $this->post($this->bayarUrl('/batal'));
        $this->travel(1)->days();
        $this->artisan('ordexa:batalkan-pesanan')->assertSuccessful();
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->statusPesanan());
    }

    // KT-124: satu pesanan tunai belum dibayar per perangkat, juga lewat pindah dari QRIS.
    public function test_tunai_belum_dibayar_dibatasi_per_perangkat(): void
    {
        $this->pesan('tunai');
        $this->tambah();
        $this->bayar('tunai')->assertRedirect($this->url('/checkout'))->assertSessionHasErrors('metode');
        $this->assertSame(1, $this->jumlahPesanan());

        // QRIS tetap bisa, tetapi tidak bisa dipindah ke kasir.
        $this->bayar('qris')->assertSessionHasNoErrors();
        $kode = $this->pesananTerakhir()->kode_pesanan;
        $this->post($this->url("/bayar/{$kode}/kasir"))->assertSessionHasErrors('bayar');
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->pesananTerakhir()->status_pesanan);
    }

    // KT-124: tiga per meja walaupun perangkatnya berganti; yang lewat dua jam tidak dihitung.
    public function test_tunai_belum_dibayar_dibatasi_per_meja(): void
    {
        foreach (range(1, 3) as $i) {
            $this->perangkatBaru();
            $this->pesan('tunai');
        }

        $this->perangkatBaru();
        $this->pindai();
        $this->tambah();
        $this->bayar('tunai')->assertSessionHasErrors('metode');
        $this->assertSame(3, $this->jumlahPesanan());

        $this->travel(121)->minutes();
        $this->bayar('tunai')->assertSessionHasNoErrors();
        $this->assertSame(4, $this->jumlahPesanan());
    }

    public function test_pesanan_hanya_bisa_dibuka_perangkat_pemesan(): void
    {
        $this->pesan();
        $this->perangkatBaru();

        foreach (['/qris', '/qris/status', '/qris/unduh', '/kasir', '/gagal'] as $sisa) {
            $this->get($this->bayarUrl($sisa))->assertNotFound();
        }
        foreach (['/qris', '/kasir', '/batal'] as $sisa) {
            $this->post($this->bayarUrl($sisa))->assertNotFound();
        }
        $kode = $this->pesananTerakhir()->kode_pesanan;
        $this->get($this->url('/pesanan/'.$kode))->assertNotFound();

        // Memakai email yang sama di pesanan lain tidak membuka pesanan orang.
        $this->pesan('tunai');
        $this->get($this->url('/pesanan/'.$kode))->assertNotFound();
    }

    public function test_gagal_lalu_coba_lagi_memakai_order_id_baru(): void
    {
        $this->pesan();
        $lama = $this->terakhir();
        $this->notifikasi($lama, 'deny')->assertOk();

        $this->get($this->bayarUrl('/qris'))->assertRedirect($this->bayarUrl('/gagal'));
        $this->get($this->bayarUrl('/gagal'))->assertOk()->assertSee('Pembayaran Gagal');

        $this->post($this->bayarUrl('/qris'))->assertRedirect($this->bayarUrl('/qris'));
        $this->assertNotSame($lama->referensi_gateway, $this->terakhir()->referensi_gateway);
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->statusPesanan());
    }

    public function test_gagal_membuat_qr_diarahkan_ke_c08(): void
    {
        $this->pindai();
        $this->tambah();
        config(['midtrans.fake' => false, 'midtrans.server_key' => '']);

        $this->bayar()->assertRedirect($this->bayarUrl('/gagal'));
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->statusPesanan());
        $this->get($this->bayarUrl('/gagal'))->assertOk();
        $this->post($this->bayarUrl('/qris'))->assertSessionHasErrors('bayar');
    }

    public function test_pindah_ke_kasir_dan_qris_yang_terlanjur_dibayar_tetap_diterima(): void
    {
        Event::fake([PesananLunas::class]);
        $this->pesan();
        $qris = $this->terakhir();

        $this->post($this->bayarUrl('/kasir'))->assertRedirect($this->bayarUrl('/kasir'));
        $this->post($this->bayarUrl('/kasir'));
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->statusPesanan());
        $this->assertSame(1, Payment::query()->withoutGlobalScope('tenant')->where('metode', 'tunai')->count());

        $this->notifikasi($qris)->assertOk();
        $this->assertSame(OrderStatus::PesananDiterima, $this->statusPesanan());
        $this->assertSame(PaymentStatus::Kedaluwarsa, $this->terakhir()->status_pembayaran);
        Event::assertDispatchedTimes(PesananLunas::class, 1);
    }

    public function test_batal_kembali_ke_menu_dan_pembayaran_susulan_tidak_menghidupkan(): void
    {
        Event::fake([PesananLunas::class]);
        $this->pesan();
        $payment = $this->terakhir();

        $this->post($this->bayarUrl('/batal'))->assertRedirect($this->url('/meja/mejasatu'));
        $this->assertSame(OrderStatus::Dibatalkan, $this->statusPesanan());

        $this->notifikasi($payment)->assertOk();
        $this->assertSame(OrderStatus::Dibatalkan, $this->statusPesanan());
        Event::assertNotDispatched(PesananLunas::class);
    }

    public function test_batal_otomatis_setelah_batas_waktu(): void
    {
        $this->pesan();
        $payment = $this->terakhir();
        MidtransFake::set($payment->referensi_gateway, 'expire', $payment->jumlah);

        // QR habis, tetapi pelanggan masih diberi waktu memilih di C-08.
        $this->travelTo($payment->waktu_kedaluwarsa->addMinute());
        $this->artisan('ordexa:batalkan-pesanan')->assertSuccessful();
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->statusPesanan());
        $this->get($this->bayarUrl('/gagal'))->assertOk()->assertSee('Batas Waktu Habis');

        $this->travelTo($payment->waktu_kedaluwarsa->addMinutes(11));
        $this->artisan('ordexa:batalkan-pesanan')->assertSuccessful();
        $this->assertSame(OrderStatus::Dibatalkan, $this->statusPesanan());
        $this->assertSame(PaymentStatus::Kedaluwarsa, $this->terakhir()->status_pembayaran);
    }

    public function test_batal_otomatis_menunggu_bila_uang_sudah_masuk(): void
    {
        $this->pesan();
        $payment = $this->terakhir();
        MidtransFake::set($payment->referensi_gateway, 'settlement', $payment->jumlah);
        $this->travelTo($payment->waktu_kedaluwarsa->addMinutes(11));

        $this->artisan('ordexa:batalkan-pesanan')->assertSuccessful();
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->statusPesanan());
    }

    public function test_toko_dinonaktifkan_menahan_percobaan_bayar_baru(): void
    {
        $this->pesan();
        $this->notifikasi($this->terakhir(), 'deny');
        $this->sebagai($this->pemilik, fn () => PosIntegration::query()->delete());

        $this->post($this->bayarUrl('/qris'))->assertSessionHasErrors('bayar');
        $this->post($this->bayarUrl('/kasir'))->assertSessionHasErrors('bayar');
        $this->assertSame(OrderStatus::MenungguPembayaran, $this->statusPesanan());
        $this->post($this->bayarUrl('/batal'));
        $this->assertSame(OrderStatus::Dibatalkan, $this->statusPesanan());
    }

    public function test_menu_menampilkan_pesanan_yang_masih_berjalan(): void
    {
        $pesanan = $this->pesan('tunai');

        $this->pindai()->assertSee($pesanan->kode_pesanan)->assertSee('Meneruskan Pesanan');
        $this->get($this->url('/pesanan/'.$pesanan->kode_pesanan))->assertOk()->assertSee($pesanan->kode_pesanan);
        $this->perangkatBaru();
        $this->pindai()->assertDontSee($pesanan->kode_pesanan);
    }

    public function test_kunci_server_tidak_pernah_sampai_ke_pelanggan(): void
    {
        $this->pesan();
        $kunci = (string) config('midtrans.server_key');
        $this->assertNotSame('', $kunci);

        foreach (['/qris', '/qris/status'] as $sisa) {
            $isi = $this->get($this->bayarUrl($sisa))->getContent();
            $this->assertStringNotContainsString($kunci, $isi);
            $this->assertStringNotContainsString(base64_encode($kunci.':'), $isi);
        }
    }
}
