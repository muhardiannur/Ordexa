<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosConnectionStatus;
use App\Jobs\SendOrderToPos;
use App\Jobs\SyncOrderStatusFromPos;
use App\Mail\ReceiptMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Support\PelacakPesanan;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/** Sprint 4.2: baca status dari POS (konfirmasi tunai, dihapus kasir, selesai) dan penjadwalnya. */
class PollPosTest extends PosSyncTestCase
{
    // Jalankan satu putaran baca untuk toko ini.
    private function baca(?int $idTenant = null): void
    {
        SyncOrderStatusFromPos::dispatchSync($idTenant ?? (int) $this->toko->id_tenant);
    }

    private function pembayaranTunai(Order $pesanan): Payment
    {
        return app(TenantContext::class)->run($pesanan->id_tenant, fn () => Payment::query()
            ->where('id_pesanan_atau_langganan', $pesanan->getKey())->where('metode', PaymentMethod::Tunai)->firstOrFail());
    }

    // Pesanan tunai yang sudah terkirim ke POS dan menunggu kasir.
    private function tunaiMenunggu(): Order
    {
        return $this->segar($this->pesan('tunai'));
    }

    public function test_kasir_menerima_tunai_pesanan_lunas_dan_struk_terkirim(): void
    {
        $pesanan = $this->tunaiMenunggu();
        // Kasir menerima uang beberapa menit setelah pesanan dibuat.
        $this->travel(5)->minutes();
        $bayarPada = now()->subMinutes(2)->startOfSecond();
        $this->posBerisi([$this->transaksi($pesanan)], [$this->barisBayar(['timestamp' => $bayarPada->toIso8601String()])]);

        $this->baca();

        $pesanan = $this->segar($pesanan);
        $this->assertSame(OrderStatus::PesananDiterima, $pesanan->status_pesanan);
        $bayar = $this->pembayaranTunai($pesanan);
        $this->assertSame(PaymentStatus::Dibayar, $bayar->status_pembayaran);
        $this->assertTrue($bayar->waktu_bayar->equalTo($bayarPada));
        $this->assertTrue(PelacakPesanan::lunas($pesanan));
        Mail::assertSent(ReceiptMail::class, 1);
        $this->assertContains('baca_status', array_column($this->catatan($pesanan), 'aksi'));
        $this->assertNotNull($this->integrasi()->terakhir_sinkron);
        // Sudah ada di POS: tidak dikirim lagi walau PesananLunas memicu pengiriman.
        $this->assertCount(1, $this->permintaan('POST', '/orders'));

        // Putaran berikutnya tidak mengubah apa pun dan tidak mengirim struk lagi.
        $this->baca();
        Mail::assertSent(ReceiptMail::class, 1);
        $this->assertCount(1, array_filter($this->catatan($pesanan), fn (array $c): bool => $c['aksi'] === 'baca_status'));
    }

    public function test_tunai_belum_dibayar_tetap_menunggu(): void
    {
        $pesanan = $this->tunaiMenunggu();
        // Baris pembayaran yang sudah dihapus kasir tidak dihitung.
        $this->posBerisi([$this->transaksi($pesanan)], [$this->barisBayar(['deleted_at' => now()->toIso8601String()])]);

        $this->baca();

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
        Mail::assertNothingSent();
    }

    public function test_pesanan_tunai_dihapus_kasir_dibatalkan(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()])], [$this->barisBayar()]);

        $this->baca();

        $pesanan = $this->segar($pesanan);
        $this->assertSame(OrderStatus::Dibatalkan, $pesanan->status_pesanan);
        $this->assertSame(PaymentStatus::Gagal, $this->pembayaranTunai($pesanan)->status_pembayaran);
        Mail::assertNothingSent();
        // Customer melihat Dibatalkan.
        $this->assertNull(PelacakPesanan::langkahAktif($pesanan));
    }

    public function test_void_dibaca_sebagai_dihapus(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['void_id' => 'void-1'])]);

        $this->baca();

        $this->assertSame(OrderStatus::Dibatalkan, $this->segar($pesanan)->status_pesanan);
    }

    public function test_pesanan_yang_sudah_lunas_tidak_dibatalkan_walau_dihapus_kasir(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->posBerisi([$this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()])]);

        $this->baca();
        $this->baca();

        $this->assertSame(OrderStatus::PesananDiterima, $this->segar($pesanan)->status_pesanan);
    }

    public function test_transaksi_ditutup_menjadi_selesai(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'ACCEPTED'])]);
        $this->baca();
        $this->assertSame(OrderStatus::PesananDiterima, $this->segar($pesanan)->status_pesanan);

        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'delivered'])]);
        $this->baca();

        $this->assertSame(OrderStatus::Selesai, $this->segar($pesanan)->status_pesanan);
        // Selesai tidak dibaca lagi.
        $sebelum = count($this->permintaan('GET', '/transactions'));
        $this->baca();
        $this->assertCount($sebelum, $this->permintaan('GET', '/transactions'));
    }

    public function test_pesanan_yang_tidak_ada_di_jendela_dibiarkan(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['id' => 'transaksi-lain'])]);

        $this->baca();

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
    }

    public function test_semua_halaman_dibaca_dan_jendela_mulai_dari_pesanan_tertua(): void
    {
        $pesanan = $this->tunaiMenunggu();
        // Transaksi pesanan ini ada di halaman kedua (per_page 100).
        $isi = array_map(fn (int $i): array => ['id' => "x-{$i}", 'receipt_code' => "X{$i}", 'deleted_at' => null], range(1, 120));
        $isi[] = $this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()]);
        $this->posBerisi($isi);

        $this->baca();

        $this->assertSame(OrderStatus::Dibatalkan, $this->segar($pesanan)->status_pesanan);
        $baca = $this->permintaan('GET', '/transactions');
        $this->assertCount(2, $baca);
        parse_str((string) parse_url($baca[0]->url(), PHP_URL_QUERY), $q);
        $this->assertSame($this->integrasi()->id_outlet_pos, $q['outlet_id']);
        $this->assertTrue(Carbon::parse($q['start_device_timestamp'])->equalTo($pesanan->waktu_dibuat->startOfSecond()));
        $this->assertTrue(Carbon::parse($q['end_device_timestamp'])->gt(now()));
    }

    public function test_pesanan_lebih_dari_24_jam_tidak_dibaca(): void
    {
        $pesanan = $this->tunaiMenunggu();
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => $pesanan->update(['waktu_dibuat' => now()->subHours(25)]));
        $this->posBerisi([$this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()])]);

        $this->baca();

        $this->assertSame([], $this->permintaan('GET', '/transactions'));
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
    }

    public function test_tanpa_pesanan_yang_ditunggu_tidak_memanggil_pos(): void
    {
        $this->baca();

        $this->assertSame([], $this->permintaan('GET', '/transactions'));
    }

    public function test_koneksi_tidak_terhubung_dilewati(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()])]);
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => PosIntegration::query()->update(['status_koneksi' => PosConnectionStatus::Gagal]));

        $this->baca();

        $this->assertSame([], $this->permintaan('GET', '/transactions'));
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
    }

    public function test_gangguan_pos_tidak_mengubah_pesanan_dan_tidak_melempar(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->pawoon('/transactions', fn () => Http::response(['message' => 'galat'], 503));

        $this->baca();

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
    }

    public function test_pembayaran_satu_pesanan_gagal_dibaca_tidak_menghentikan_yang_lain(): void
    {
        $pertama = $this->tunaiMenunggu();
        $this->perangkatBaru();
        $kedua = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pertama), $this->transaksi($kedua)], [$this->barisBayar()]);
        $this->pawoon('/transactions/'.$pertama->id_pesanan_pos.'/payments', fn () => Http::response(['message' => 'galat'], 500));

        $this->baca();

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pertama)->status_pesanan);
        $this->assertSame(OrderStatus::PesananDiterima, $this->segar($kedua)->status_pesanan);
    }

    public function test_tenant_lain_tidak_ikut_terbaca(): void
    {
        $pesanan = $this->tunaiMenunggu();
        [, $lain] = $this->bukaToko('toko2@contoh.test', 'mejadua');
        $this->posBerisi([$this->transaksi($pesanan, ['deleted_at' => now()->toIso8601String()])]);

        $this->baca((int) $lain->id_tenant);

        $this->assertSame([], $this->permintaan('GET', '/transactions'));
        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
    }

    public function test_command_mengantrekan_tenant_dengan_interval_adaptif(): void
    {
        $this->tunaiMenunggu();
        Queue::fake(SyncOrderStatusFromPos::class);

        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, fn (SyncOrderStatusFromPos $j): bool => $j->idTenant === (int) $this->toko->id_tenant);

        // Masih dalam 10 detik: tidak diantrekan lagi.
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 1);

        $this->travel(11)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 2);
    }

    public function test_tenant_tanpa_tunai_menunggu_dibaca_tiap_menit(): void
    {
        $this->pesanQrisLunas();
        Queue::fake(SyncOrderStatusFromPos::class);

        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        $this->travel(11)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 1);

        $this->travel(60)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 2);
    }

    public function test_command_melewati_tenant_tanpa_pesanan_dan_integrasi_tidak_terhubung(): void
    {
        $pesanan = $this->tunaiMenunggu();
        // Tenant lain tanpa pesanan apa pun.
        $this->bukaToko('toko2@contoh.test', 'mejadua');
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => PosIntegration::query()->update(['status_koneksi' => PosConnectionStatus::Nonaktif]));
        Queue::fake(SyncOrderStatusFromPos::class);

        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_pengiriman_yang_terhenti_ditandai_gagal_supaya_bisa_dikirim_ulang(): void
    {
        $pesanan = $this->pesanQrisLunas();
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => Order::query()->whereKey($pesanan->getKey())
            ->update(['id_pesanan_pos' => null, 'status_sinkron_pos' => 'mengirim']));
        $this->travel(30)->minutes();

        // Belum lewat batas waktu percobaan ulang beserta jeda terakhir.
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        $this->assertSame('mengirim', $this->segar($pesanan)->status_sinkron_pos->value);

        Cache::forget('pos-terhenti');
        $this->travel(60)->minutes();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();

        $pesanan = $this->segar($pesanan);
        $this->assertSame('gagal', $pesanan->status_sinkron_pos->value);
        $log = $this->catatan($pesanan);
        $this->assertStringContainsString('terhenti', (string) $log[array_key_last($log)]['pesan']);

        // Pengiriman ulang (manual) setelah itu berjalan seperti biasa.
        SendOrderToPos::dispatchSync((int) $pesanan->id_tenant, (int) $pesanan->getKey(), true);
        $this->assertSame('berhasil', $this->segar($pesanan)->status_sinkron_pos->value);
    }

    public function test_pengiriman_yang_masih_diulang_tidak_ditandai_terhenti(): void
    {
        $this->pawoonGagal(500);
        $pesanan = $this->pesanQrisLunas();
        // Percobaan terakhir baru saja terjadi, walau pesanannya sudah lama.
        app(TenantContext::class)->run($pesanan->id_tenant, fn () => Order::query()->whereKey($pesanan->getKey())->update(['updated_at' => now()->subHours(3)]));

        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();

        $this->assertSame('mengirim', $this->segar($pesanan)->status_sinkron_pos->value);
    }
}
