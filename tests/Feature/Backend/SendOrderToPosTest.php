<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Jobs\SendOrderToPos;
use App\Models\Order;
use App\Models\PosIntegration;
use App\Services\Pawoon\PawoonFake;
use App\Services\Pawoon\PawoonOrderService;
use App\Services\Pawoon\PawoonTransactionService;
use App\Support\PelacakPesanan;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/** Sprint 4.1: kirim pesanan ke POS (QRIS dan tunai), idempotensi, ulangan, dan log sinkronisasi. */
class SendOrderToPosTest extends PosSyncTestCase
{
    // Kirim ulang job untuk pesanan yang sama.
    private function kirimLagi(Order $pesanan, bool $sekali = false, ?int $mulai = null): void
    {
        SendOrderToPos::dispatchSync((int) $pesanan->id_tenant, (int) $pesanan->getKey(), $sekali, $mulai);
    }

    public function test_qris_lunas_dikirim_dengan_pembayaran_dan_diterima_manual(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $integrasi = $this->integrasi();
        $isi = $this->kiriman();

        $this->assertSame($pesanan->kode_pesanan, $isi['receipt_code']);
        $this->assertSame($integrasi->id_outlet_pos, $isi['outlet_id']);
        $this->assertSame($integrasi->id_tipe_penjualan_pos, $isi['company_sales_type_id']);
        $this->assertSame('manual', $isi['feature_flags']['order_accepted_type']);
        $this->assertSame(['amount' => 20000, 'method' => 'others', 'company_payment_method_id' => $integrasi->id_metode_bayar_qris_pos], $isi['payment']);
        $this->assertSame('Meja 01', $isi['customer_name']);
        $this->assertSame('Meja 01', $isi['notes']);
        $this->assertSame($pesanan->waktu_dibuat->toIso8601String(), $isi['order_time']);
        $this->assertSame([['product_id' => 'pos-'.$this->kopi->id_menu, 'qty' => 1, 'price' => 20000, 'notes' => '']], $isi['items']);

        $this->assertSame(PosSyncStatus::Berhasil, $pesanan->status_sinkron_pos);
        $this->assertSame(PawoonFake::idTransaksi($pesanan->kode_pesanan), $pesanan->id_pesanan_pos);
        $this->assertSame(OrderStatus::PesananDiterima, $pesanan->status_pesanan);
        $this->assertTrue(PelacakPesanan::tercatat($pesanan));
        $this->assertSame([
            ['aksi' => 'kirim_pesanan', 'status' => 'berhasil', 'percobaan' => 1, 'pesan' => null],
            ['aksi' => 'kirim_pembayaran', 'status' => 'berhasil', 'percobaan' => 1, 'pesan' => null],
        ], $this->catatan($pesanan));
        // Untuk blok Status sistem T-01.
        $this->assertNotNull($this->integrasi()->terakhir_sinkron);
    }

    public function test_tunai_dikirim_saat_dibuat_sebagai_belum_dibayar(): void
    {
        $pesanan = $this->pesan('tunai');
        $pesanan = $this->segar($pesanan);
        $isi = $this->kiriman();

        $this->assertSame('manual', $isi['feature_flags']['order_accepted_type']);
        // Pawoon mewajibkan blok payment; tunai dikirim sebagai cash dan menunggu Accept kasir.
        $this->assertSame(['amount' => 20000, 'method' => 'cash'], $isi['payment']);
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $pesanan->status_pesanan);
        $this->assertSame(PosSyncStatus::Berhasil, $pesanan->status_sinkron_pos);
        $this->assertNotNull($pesanan->id_pesanan_pos);
        // Tidak ada pembayaran yang dikirim, jadi tidak ada baris kirim_pembayaran.
        $this->assertSame(['kirim_pesanan'], array_column($this->catatan($pesanan), 'aksi'));
    }

    public function test_pindah_dari_qris_ke_kasir_mengirim_sebagai_tunai_dan_qris_belum_lunas_tidak_dikirim(): void
    {
        $this->pesan('qris');
        $this->assertSame([], $this->permintaan('POST', '/orders'));
        $this->assertNull($this->segar()->status_sinkron_pos);

        $this->post($this->url('/bayar/'.$this->pesananTerakhir()->kode_pesanan.'/kasir'));

        $this->assertCount(1, $this->permintaan('POST', '/orders'));
        $this->assertSame('manual', $this->kiriman()['feature_flags']['order_accepted_type']);
        $this->assertSame(PosSyncStatus::Berhasil, $this->segar()->status_sinkron_pos);
    }

    public function test_tidak_terkirim_ganda_walau_job_dan_notifikasi_diulang(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->notifikasi($this->terakhir())->assertOk();
        $this->kirimLagi($pesanan);
        $this->kirimLagi($pesanan);

        $this->assertCount(1, $this->permintaan('POST', '/orders'));
        $this->assertCount(2, $this->catatan($pesanan));
    }

    public function test_tunai_yang_ternyata_dibayar_qris_tidak_dikirim_dua_kali_dan_dicatat_untuk_kasir(): void
    {
        // QRIS dibuat, pelanggan pindah ke kasir (terkirim sebagai belum dibayar), lalu QRIS-nya tetap dibayar.
        $pesanan = $this->pesan('qris');
        $qris = $this->terakhir();
        $this->post($this->url('/bayar/'.$pesanan->kode_pesanan.'/kasir'));
        $this->assertCount(1, $this->permintaan('POST', '/orders'));

        $this->notifikasi($qris)->assertOk();
        $this->notifikasi($qris)->assertOk();

        $pesanan = $this->segar($pesanan);
        $this->assertSame(OrderStatus::PesananDiterima, $pesanan->status_pesanan);
        $this->assertSame(PosSyncStatus::Berhasil, $pesanan->status_sinkron_pos);
        $this->assertCount(1, $this->permintaan('POST', '/orders'));
        // Dicatat sekali supaya kasir tahu pesanan ini sudah dibayar lewat QRIS.
        $susulan = array_values(array_filter($this->catatan($pesanan), fn (array $c): bool => $c['aksi'] === 'kirim_pembayaran'));
        $this->assertCount(1, $susulan);
        $this->assertSame('gagal', $susulan[0]['status']);
    }

    public function test_opsi_pawoon_dikirim_sebagai_modifier_dan_opsi_buatan_sebagai_catatan(): void
    {
        $this->pindai();
        $pesanan = $this->pesananLangsung([
            // Opsi asal Pawoon yang masih milik produk (ada di fixture modifier).
            ['nama_grup' => 'Add-Ons', 'nama_opsi' => 'Pake mentega', 'tambahan_harga' => 1500, 'id_opsi_pos' => 'mod-001'],
            // Opsi asal Pawoon yang sudah tidak ada di produk: jadi catatan dan harga item.
            ['nama_grup' => 'Add-Ons', 'nama_opsi' => 'Pake keju', 'tambahan_harga' => 3000, 'id_opsi_pos' => 'mod-lama'],
            // Opsi buatan Ordexa.
            ['nama_grup' => 'Gula', 'nama_opsi' => 'Less sugar', 'tambahan_harga' => 0],
        ], 20000 + 1500 + 3000);

        $this->kirimLagi($pesanan);
        $baris = $this->kiriman()['items'][0];

        $this->assertSame(2, $baris['qty']);
        $this->assertSame([['modifier_id' => 'mod-001', 'price' => 1500, 'qty' => 1]], $baris['modifiers']);
        // Harga item = harga satuan dikurangi modifier yang dikirim terpisah.
        $this->assertSame(23000, $baris['price']);
        $this->assertSame('Pake keju, Less sugar | Catatan: es sedikit', $baris['notes']);
        $this->assertSame('Meja 01 | Catatan: jangan pedas', $this->kiriman()['notes']);
        // Total yang dikirim = total pesanan.
        $this->assertSame($pesanan->total_harga, ($baris['price'] + 1500) * $baris['qty']);
    }

    public function test_varian_dikirim_sebagai_produk_varian_yang_dipilih(): void
    {
        $this->pindai();
        $pesanan = $this->pesananLangsung([
            ['nama_grup' => 'Varian', 'nama_opsi' => 'Large', 'tambahan_harga' => 5000, 'id_produk_pos' => 'varian-large'],
        ], 25000, 1);

        $this->kirimLagi($pesanan);
        $baris = $this->kiriman()['items'][0];

        $this->assertSame('varian-large', $baris['product_id']);
        $this->assertSame(25000, $baris['price']);
        $this->assertArrayNotHasKey('modifiers', $baris);
        // Nama varian sudah jadi produknya sendiri, tidak diulang di catatan.
        $this->assertSame('Catatan: es sedikit', $baris['notes']);
    }

    public function test_gangguan_pos_tetap_mengirim_lalu_gagal_setelah_batas_waktu(): void
    {
        $this->pawoonGagal(503);
        $pesanan = $this->pesanQrisLunas();

        // Masih diulang: status Mengirim… dan satu catatan gagal.
        $this->assertSame(PosSyncStatus::Mengirim, $pesanan->status_sinkron_pos);
        $this->assertNull($pesanan->id_pesanan_pos);
        $this->assertSame(['gagal'], array_column($this->catatan($pesanan), 'status'));

        // Percobaan terakhir sesudah batas 1 jam: Gagal.
        $this->kirimLagi($pesanan, mulai: now()->subMinutes(61)->getTimestamp());

        $pesanan = $this->segar($pesanan);
        $this->assertSame(PosSyncStatus::Gagal, $pesanan->status_sinkron_pos);
        $this->assertSame([1, 2], array_column($this->catatan($pesanan), 'percobaan'));
        $this->assertStringContainsString('HTTP 503', $this->catatan($pesanan)[1]['pesan']);
        // Pesanan tetap lunas dan tidak hilang.
        $this->assertSame(OrderStatus::PesananDiterima, $pesanan->status_pesanan);
    }

    public function test_jeda_ulang_mengikuti_config_dan_berhenti_di_jeda_terakhir(): void
    {
        $this->pawoonGagal(500);
        $pesanan = $this->pesanQrisLunas();

        // Percobaan pertama sudah jalan; berikutnya 5, 15, lalu tetap 15 menit.
        foreach ([300, 900, 900] as $detik) {
            $job = new SendOrderToPos((int) $pesanan->id_tenant, (int) $pesanan->getKey());
            $job->withFakeQueueInteractions();
            app(TenantContext::class)->run($pesanan->id_tenant, fn () => $job->handle(app(PawoonOrderService::class), app(PawoonTransactionService::class)));
            $job->assertReleased($detik);
        }

        $this->assertSame(PosSyncStatus::Mengirim, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_percobaan_ulang_mencari_dulu_dan_tidak_mengirim_dobel(): void
    {
        // Kiriman pertama gagal di jalan, padahal POS sudah menerimanya.
        $this->pawoonGagal(504);
        $pesanan = $this->pesanQrisLunas();
        $this->assertCount(1, $this->permintaan('POST', '/orders'));

        $this->pawoon('/orders', null);
        $this->posBerisi([$this->transaksi($pesanan, ['id' => 'trx-sudah-ada'])]);
        $this->kirimLagi($pesanan);

        $pesanan = $this->segar($pesanan);
        $this->assertSame('trx-sudah-ada', $pesanan->id_pesanan_pos);
        $this->assertSame(PosSyncStatus::Berhasil, $pesanan->status_sinkron_pos);
        $this->assertCount(1, $this->permintaan('POST', '/orders'));
        $this->assertStringContainsString('sudah ada di POS', $this->catatan($pesanan)[1]['pesan']);
        // Jendela pencarian memuat waktu pesanan dibuat.
        $baca = $this->permintaan('GET', '/transactions')[0];
        parse_str((string) parse_url($baca->url(), PHP_URL_QUERY), $q);
        $this->assertSame($this->integrasi()->id_outlet_pos, $q['outlet_id']);
        $this->assertTrue(Carbon::parse($q['start_device_timestamp'])->lte($pesanan->waktu_dibuat));
    }

    public function test_percobaan_ulang_tanpa_jejak_di_pos_mengirim_dengan_kode_pesanan_yang_sama(): void
    {
        $this->pawoonGagal(500);
        $pesanan = $this->pesanQrisLunas();

        $this->pawoon('/orders', null);
        $this->posBerisi([]);
        $this->kirimLagi($pesanan);

        $this->assertCount(2, $this->permintaan('POST', '/orders'));
        $this->assertSame($this->kiriman(0)['receipt_code'], $this->kiriman(1)['receipt_code']);
        $this->assertSame(PosSyncStatus::Berhasil, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_kredensial_ditolak_tidak_diulang_dan_koneksi_ditandai_gagal(): void
    {
        $this->pawoonGagal(401);
        $pesanan = $this->pesanQrisLunas();

        $this->assertSame(PosSyncStatus::Gagal, $pesanan->status_sinkron_pos);
        $this->assertSame(1, count($this->catatan($pesanan)));
        $this->assertSame(PosConnectionStatus::Gagal, $this->integrasi()->status_koneksi);
    }

    public function test_pesanan_ditolak_pos_tidak_diulang(): void
    {
        $this->pawoonGagal(422);
        $pesanan = $this->pesanQrisLunas();

        $this->assertSame(PosSyncStatus::Gagal, $pesanan->status_sinkron_pos);
        $this->assertCount(1, $this->permintaan('POST', '/orders'));
    }

    public function test_kirim_ulang_manual_hanya_satu_percobaan(): void
    {
        $this->pawoonGagal(500);
        $pesanan = $this->pesanQrisLunas();
        $this->assertSame(PosSyncStatus::Mengirim, $pesanan->status_sinkron_pos);

        $this->posBerisi([]);
        $this->kirimLagi($pesanan, sekali: true);

        $this->assertSame(PosSyncStatus::Gagal, $this->segar($pesanan)->status_sinkron_pos);

        // Penyebabnya diperbaiki, kirim ulang berikutnya berhasil.
        $this->pawoon('/orders', null);
        $this->kirimLagi($pesanan, sekali: true);

        $this->assertSame(PosSyncStatus::Berhasil, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_menu_yang_tidak_terhubung_lagi_gagal_tanpa_memanggil_pos(): void
    {
        $this->pindai();
        $pesanan = $this->pesananLangsung([], 20000, 1);
        app(TenantContext::class)->run($this->toko->id_tenant, fn () => $this->kopi->pemetaan()->delete());

        $this->kirimLagi($pesanan);

        $this->assertSame([], $this->permintaan('POST', '/orders'));
        $this->assertSame(PosSyncStatus::Gagal, $this->segar($pesanan)->status_sinkron_pos);
        $this->assertStringContainsString('Kopi Susu', $this->catatan($pesanan)[0]['pesan']);
    }

    public function test_pos_diputus_gagal_tanpa_memanggil_pos(): void
    {
        $this->pindai();
        $pesanan = $this->pesananLangsung([], 20000, 1);
        app(TenantContext::class)->run($this->toko->id_tenant, fn () => PosIntegration::query()->update(['status_koneksi' => PosConnectionStatus::Nonaktif]));

        $this->kirimLagi($pesanan);

        $this->assertSame([], $this->permintaan('POST', '/orders'));
        $this->assertSame(PosSyncStatus::Gagal, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_pesanan_belum_lunas_atau_dibatalkan_tidak_dikirim(): void
    {
        $qris = $this->pesan('qris');
        $this->kirimLagi($qris);
        $this->assertSame([], $this->permintaan('POST', '/orders'));

        $this->post($this->url('/bayar/'.$qris->kode_pesanan.'/batal'));
        $this->kirimLagi($qris);
        $this->assertSame([], $this->permintaan('POST', '/orders'));
        $this->assertNull($this->segar($qris)->id_pesanan_pos);
    }

    public function test_job_tenant_lain_tidak_menyentuh_pesanan(): void
    {
        $pesanan = $this->pesanQrisLunas();
        [, $lain] = $this->bukaToko('toko2@contoh.test', 'mejadua');
        $this->perangkatBaru();
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => $pesanan->update(['id_pesanan_pos' => null, 'status_sinkron_pos' => null]));
        $sebelum = count($this->permintaan('POST', '/orders'));

        SendOrderToPos::dispatchSync((int) $lain->id_tenant, (int) $pesanan->getKey());

        $this->assertCount($sebelum, $this->permintaan('POST', '/orders'));
        $this->assertNull($this->segar($pesanan)->id_pesanan_pos);
    }

    public function test_rahasia_tidak_ikut_ke_isi_permintaan_log_maupun_catatan(): void
    {
        Log::spy();
        $this->pawoonGagal(500);
        $pesanan = $this->pesanQrisLunas();
        $this->pawoon('/orders', null);
        $this->kirimLagi($pesanan);

        foreach ($this->permintaan('POST', '/orders') as $r) {
            $this->assertStringNotContainsString(self::SECRET, json_encode($r->data()));
            $this->assertStringNotContainsString(self::APP_ID, json_encode($r->data()));
            $this->assertStringNotContainsString(self::TOKEN, json_encode($r->data()));
        }

        foreach ($this->catatan($pesanan) as $c) {
            $this->assertStringNotContainsString(self::TOKEN, (string) $c['pesan']);
            $this->assertStringNotContainsString(self::SECRET, (string) $c['pesan']);
        }
    }
}
