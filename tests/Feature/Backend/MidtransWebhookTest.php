<?php

namespace Tests\Feature\Backend;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Mail\ActivationMail;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Midtrans\MidtransClient;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\MidtransFake;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

/** Backend 1.6: webhook Midtrans (signature, cek ulang, jumlah, idempoten, pemetaan status). */
class MidtransWebhookTest extends BillingTestCase
{
    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->daftar();
        $this->post('/daftar/paket', ['id_paket' => $this->paket('Basic')->id_paket]);
        $this->payment = $this->terakhir();
        $this->flushSession();
    }

    public function test_tanda_tangan_salah_atau_isian_kurang_ditolak(): void
    {
        $this->notifikasi($this->payment, ubah: ['signature_key' => str_repeat('0', 128)])->assertForbidden();
        $this->postJson('/webhook/midtrans', ['order_id' => $this->payment->referensi_gateway])->assertStatus(400);
        $this->postJson('/webhook/midtrans', ['order_id' => ['x'], 'status_code' => '200', 'gross_amount' => '1', 'signature_key' => 'x'])->assertStatus(400);
        $this->post('/webhook/midtrans')->assertStatus(400);

        $this->belumBerubah();
    }

    public function test_tanda_tangan_dari_kunci_lain_ditolak(): void
    {
        MidtransFake::set($this->payment->referensi_gateway, 'settlement', 149000);
        $isi = MidtransFake::fixture('notification', $this->payment->referensi_gateway, 149000, 'settlement');
        $isi['signature_key'] = hash('sha512', $isi['order_id'].$isi['status_code'].$isi['gross_amount'].'kunci-lain');

        $this->postJson('/webhook/midtrans', $isi)->assertForbidden();
        $this->belumBerubah();
    }

    public function test_notifikasi_tidak_dipercaya_tanpa_status_dari_midtrans(): void
    {
        // Notifikasi bertanda tangan sah mengaku lunas, tetapi Midtrans bilang masih menunggu.
        $isi = MidtransFake::fixture('notification', $this->payment->referensi_gateway, 149000, 'settlement');

        $this->postJson('/webhook/midtrans', $isi)->assertOk();

        $this->belumBerubah();
    }

    public function test_jumlah_berbeda_tidak_mengaktifkan_apa_pun(): void
    {
        MidtransFake::set($this->payment->referensi_gateway, 'settlement', 1000);

        $this->postJson('/webhook/midtrans', MidtransFake::fixture('notification', $this->payment->referensi_gateway, 1000, 'settlement'))
            ->assertStatus(422);

        $this->belumBerubah();
    }

    public function test_status_midtrans_tidak_bisa_dicek_meminta_kirim_ulang(): void
    {
        $isi = MidtransFake::fixture('notification', $this->payment->referensi_gateway, 149000, 'settlement');
        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('waktu habis'));

        $this->postJson('/webhook/midtrans', $isi)->assertStatus(502);

        $this->belumBerubah();
    }

    public function test_notifikasi_yang_sama_hanya_diproses_sekali(): void
    {
        $this->notifikasi($this->payment)->assertOk();
        $akhir = Subscription::query()->withoutGlobalScopes()->sole()->tanggal_berakhir;
        $waktu = $this->terakhir()->waktu_bayar;

        $this->travel(5)->minutes();
        $this->notifikasi($this->payment)->assertOk();
        $this->notifikasi($this->payment)->assertOk();

        $this->assertTrue($akhir->equalTo(Subscription::query()->withoutGlobalScopes()->sole()->tanggal_berakhir));
        $this->assertTrue($waktu->equalTo($this->terakhir()->waktu_bayar));
        Mail::assertQueuedCount(1);
        Mail::assertQueued(ActivationMail::class);
    }

    public function test_pemetaan_status(): void
    {
        $harapan = [
            'pending' => PaymentStatus::Menunggu,
            'expire' => PaymentStatus::Kedaluwarsa,
            'deny' => PaymentStatus::Gagal,
            'cancel' => PaymentStatus::Gagal,
            'failure' => PaymentStatus::Gagal,
            'capture' => PaymentStatus::Dibayar,
        ];

        foreach ($harapan as $midtrans => $status) {
            $this->payment->forceFill(['status_pembayaran' => PaymentStatus::Menunggu])->saveQuietly();
            $this->notifikasi($this->payment, $midtrans)->assertOk();
            $this->assertSame($status, $this->terakhir()->status_pembayaran, $midtrans);
        }
    }

    public function test_status_lunas_tidak_diturunkan(): void
    {
        $this->notifikasi($this->payment);

        foreach (['expire', 'deny', 'pending', 'refund'] as $status) {
            $this->notifikasi($this->payment, $status)->assertOk();
        }

        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);
        $this->assertSame(TenantStatus::Aktif, Tenant::query()->sole()->status);
    }

    public function test_lunas_setelah_kedaluwarsa_tetap_diaktifkan(): void
    {
        $this->travel(15)->minutes();
        $this->notifikasi($this->payment, 'expire');
        $this->notifikasi($this->payment, 'settlement');

        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);
        $this->assertSame(TenantStatus::Aktif, Tenant::query()->sole()->status);
    }

    public function test_pembayaran_tidak_mengaktifkan_tenant_yang_ditangguhkan(): void
    {
        Tenant::query()->sole()->forceFill(['status' => TenantStatus::Ditangguhkan])->save();

        $this->notifikasi($this->payment)->assertOk();

        $this->assertSame(TenantStatus::Ditangguhkan, Tenant::query()->sole()->status);
        $this->assertSame(SubscriptionStatus::Aktif, Subscription::query()->withoutGlobalScopes()->sole()->status);
        Mail::assertNothingQueued();
    }

    public function test_order_tidak_dikenal_atau_pesanan_diabaikan(): void
    {
        foreach (['LGN-9999-1', 'payment_notif_test_G000_x', 'PSN-0001-1'] as $orderId) {
            $this->postJson('/webhook/midtrans', MidtransFake::fixture('notification', $orderId, 149000, 'settlement'))->assertOk();
        }

        $this->belumBerubah();
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_webhook_tidak_butuh_token_csrf(): void
    {
        $this->assertContains('webhook/midtrans', app(ValidateCsrfToken::class)->getExcludedPaths());
    }

    public function test_klien_menolak_mode_tiruan_di_production_dan_kunci_kosong(): void
    {
        config(['midtrans.fake' => false, 'midtrans.server_key' => '']);
        $this->expectException(MidtransException::class);
        $this->expectExceptionMessage('MIDTRANS_SERVER_KEY belum diisi');

        app(MidtransClient::class)->status('LGN-0001-1');
    }

    public function test_server_key_hanya_sebagai_basic_auth(): void
    {
        $key = (string) config('midtrans.server_key');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode($key.':'))
            && ! str_contains($request->body(), $key));
    }

    public function test_alat_uji_memproses_pembayaran_tanpa_tunnel(): void
    {
        config(['midtrans.fake' => true]);

        $this->artisan('ordexa:midtrans', ['order_id' => $this->payment->referensi_gateway, '--tiru' => 'settlement', '--kirim' => true])
            ->expectsOutputToContain('Webhook        : HTTP 200')->assertSuccessful();

        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);

        config(['midtrans.is_production' => true]);
        $this->artisan('ordexa:midtrans')->assertFailed();
    }

    public function test_alat_uji_tunggu_memproses_setelah_dibayar_di_simulator(): void
    {
        config(['midtrans.fake' => true]);
        $orderId = $this->payment->referensi_gateway;
        MidtransFake::set($orderId, 'pending', $this->payment->jumlah);

        // Jeda kedua: pembayaran dianggap sudah dibayar di simulator.
        Sleep::fake();
        $jeda = 0;
        Sleep::whenFakingSleep(function () use (&$jeda, $orderId) {
            if (++$jeda === 2) {
                MidtransFake::set($orderId, 'settlement', $this->payment->jumlah);
            }
        });

        $this->artisan('ordexa:midtrans', ['order_id' => $orderId, '--tunggu' => true])
            ->expectsOutputToContain('Menunggu pembayaran di simulator')
            ->expectsOutputToContain('Webhook        : HTTP 200')->assertSuccessful();

        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);
        Sleep::assertSleptTimes(2);
    }

    public function test_alat_uji_tunggu_berhenti_bila_qr_kedaluwarsa(): void
    {
        config(['midtrans.fake' => true]);
        $orderId = $this->payment->referensi_gateway;
        MidtransFake::set($orderId, 'pending', $this->payment->jumlah);
        Payment::query()->withoutGlobalScopes()->whereKey($this->payment->getKey())
            ->update(['waktu_kedaluwarsa' => now()->subMinute()]);

        Sleep::fake(syncWithCarbon: true);

        $this->artisan('ordexa:midtrans', ['order_id' => $orderId, '--tunggu' => true])
            ->expectsOutputToContain('QR sudah kedaluwarsa')->assertFailed();

        $this->belumBerubah();
    }

    private function belumBerubah(): void
    {
        $this->assertSame(PaymentStatus::Menunggu, $this->terakhir()->status_pembayaran);
        $this->assertSame(TenantStatus::MenungguPembayaran, Tenant::query()->sole()->status);
        $this->assertSame(SubscriptionStatus::Menunggu, Subscription::query()->withoutGlobalScopes()->sole()->status);
        Mail::assertNothingQueued();
    }
}
