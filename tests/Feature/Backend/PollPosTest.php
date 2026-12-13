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
use App\Models\SyncLog;
use App\Models\Tenant;
use App\Notifications\OrderRejectedNotification;
use App\Support\PelacakPesanan;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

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
        // Kasir menyelesaikan transaksi beberapa menit setelah pesanan dibuat.
        $this->travel(5)->minutes();
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'delivered'])]);

        $this->baca();

        $pesanan = $this->segar($pesanan);
        $this->assertSame(OrderStatus::Selesai, $pesanan->status_pesanan);
        $bayar = $this->pembayaranTunai($pesanan);
        $this->assertSame(PaymentStatus::Dibayar, $bayar->status_pembayaran);
        $this->assertTrue($bayar->waktu_bayar->greaterThan($pesanan->waktu_dibuat));
        $this->assertTrue(PelacakPesanan::lunas($pesanan));
        Mail::assertSent(ReceiptMail::class, 1);
        $this->assertNotNull($this->integrasi()->terakhir_sinkron);
        // Sudah ada di POS: tidak dikirim lagi walau PesananLunas memicu pengiriman.
        $this->assertCount(1, $this->permintaan('POST', '/orders'));

        // Putaran berikutnya tidak mengubah apa pun dan tidak mengirim struk lagi.
        $this->baca();
        Mail::assertSent(ReceiptMail::class, 1);
        $this->assertCount(2, array_filter($this->catatan($pesanan), fn (array $c): bool => $c['aksi'] === 'baca_status'));
    }

    // Menekan terima belum berarti uang diterima: hanya kalimat di halaman pelanggan yang berubah.
    public function test_tunai_diterima_kasir_belum_lunas(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'submitted'])], [$this->barisBayar(['status' => 'paid'])]);
        $this->baca();
        $this->assertFalse(app(TenantContext::class)->run($pesanan->id_tenant, fn () => PelacakPesanan::diterimaKasir($this->segar($pesanan))));

        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'accepted'])]);
        $this->baca();
        $this->baca();

        $this->assertSame(OrderStatus::MenungguPembayaranTunai, $this->segar($pesanan)->status_pesanan);
        $this->assertTrue(app(TenantContext::class)->run($pesanan->id_tenant, fn () => PelacakPesanan::diterimaKasir($this->segar($pesanan))));
        // Dicatat sekali saja walau dibaca berulang.
        $this->assertCount(1, array_filter($this->catatan($pesanan), fn (array $c): bool => $c['aksi'] === 'baca_status'));
        Mail::assertNothingSent();

        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'delivered'])]);
        $this->baca();

        $this->assertSame(OrderStatus::Selesai, $this->segar($pesanan)->status_pesanan);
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

    // Batal di layar isi nominal: Pawoon menandai failed, tanpa menghapus transaksinya.
    public function test_batal_di_layar_nominal_dibaca_sebagai_dibatalkan(): void
    {
        $pesanan = $this->tunaiMenunggu();
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'failed'])]);

        $this->baca();

        $this->assertSame(OrderStatus::Dibatalkan, $this->segar($pesanan)->status_pesanan);
        Mail::assertNothingSent();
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

        Notification::fake();
        $this->baca();
        $this->baca();

        $pesanan = $this->segar($pesanan);
        $this->assertSame(OrderStatus::PesananDiterima, $pesanan->status_pesanan);
        // Pelanggan diberi tahu lewat pelacak, Owner sekali saja lewat notifikasi.
        app(TenantContext::class)->run($pesanan->id_tenant, function () use ($pesanan): void {
            $data = PelacakPesanan::data($pesanan);
            $this->assertSame([true, null, true, true], [$data['ditolak'], $data['langkah_aktif'], $data['selesai'], $data['lunas']]);
            $this->assertSame('Tidak Bisa Diproses', PelacakPesanan::label($pesanan));
        });
        Notification::assertSentTimes(OrderRejectedNotification::class, 1);
        // Owner melihat badge Dibatalkan, dan tab Aktif tidak memuatnya lagi.
        $this->actingAs($this->pemilik)->get(route('orders.index'))->assertOk()->assertSee('Dibatalkan')->assertDontSee('Perlu refund');
        $this->actingAs($this->pemilik)->get(route('orders.index', ['tab' => 'aktif']))->assertOk()->assertDontSee($pesanan->kode_pesanan);
        $this->actingAs($this->pemilik)->get(route('orders.show', $pesanan->id_pesanan))->assertOk()->assertSeeInOrder(['Dibatalkan', 'ke pelanggan', 'Dibatalkan kasir']);
        // Ringkasan hanya tampil sesudah setup awal tuntas.
        Tenant::query()->whereKey($pesanan->id_tenant)->update(['setup_selesai_pada' => now()]);
        $this->actingAs($this->pemilik->fresh())->get(route('dashboard'))->assertOk()->assertSee('Dibatalkan');
    }

    public function test_transaksi_ditutup_menjadi_selesai(): void
    {
        $pesanan = $this->pesanQrisLunas();
        // Belum disentuh kasir.
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'submitted'])]);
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

    // QRIS tidak punya langkah bayar di kasir, jadi menekan terima sudah menutup pesanan.
    public function test_qris_diterima_kasir_menjadi_selesai(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->posBerisi([$this->transaksi($pesanan, ['online_order_status' => 'accepted'])]);

        $this->baca();

        $this->assertSame(OrderStatus::Selesai, $this->segar($pesanan)->status_pesanan);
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

    public function test_satu_pesanan_bermasalah_tidak_menghentikan_yang_lain(): void
    {
        $pertama = $this->tunaiMenunggu();
        $this->perangkatBaru();
        $kedua = $this->tunaiMenunggu();
        $this->posBerisi([
            $this->transaksi($pertama, ['online_order_status' => 'delivered']),
            $this->transaksi($kedua, ['online_order_status' => 'delivered']),
        ]);
        // Galat buatan saat mencatat pesanan pertama.
        SyncLog::creating(function (SyncLog $log) use ($pertama): void {
            if ((int) $log->id_pesanan === (int) $pertama->getKey()) {
                throw new RuntimeException('galat');
            }
        });

        $this->baca();

        $this->assertSame(OrderStatus::Selesai, $this->segar($kedua)->status_pesanan);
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

        // Masih dalam jeda: tidak diantrekan lagi.
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 1);

        $this->travel(11)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 2);
    }

    public function test_tenant_tanpa_tunai_menunggu_dibaca_tiap_5_detik(): void
    {
        $this->pesanQrisLunas();
        Queue::fake(SyncOrderStatusFromPos::class);

        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        $this->travel(2)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 1);

        $this->travel(4)->seconds();
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();
        Queue::assertPushed(SyncOrderStatusFromPos::class, 2);
    }

    public function test_pesanan_tunai_baru_tidak_ikut_menunggu_jeda_yang_lebih_panjang(): void
    {
        config(['pawoon.poll_interval_diterima' => 60]);
        $this->pesanQrisLunas();
        Queue::fake(SyncOrderStatusFromPos::class);
        $this->artisan('ordexa:baca-transaksi-pos')->assertSuccessful();

        // Pesanan tunai masuk tepat sesudah pembacaan lambat: dibaca pada giliran berikutnya.
        $this->perangkatBaru();
        $this->tunaiMenunggu();
        $this->travel(1)->seconds();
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
