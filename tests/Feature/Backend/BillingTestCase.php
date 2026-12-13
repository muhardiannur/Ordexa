<?php

namespace Tests\Feature\Backend;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Midtrans\MidtransFake;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Dasar test pembayaran langganan: paket asli dan Midtrans tiruan dari fixtures. */
abstract class BillingTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(PlanSeeder::class);
        MidtransFake::install();
    }

    protected function paket(string $nama): SubscriptionPlan
    {
        return SubscriptionPlan::query()->where('nama_paket', $nama)->firstOrFail();
    }

    // Kirim form P-02. Email langsung ditandai terverifikasi, kecuali test itu menguji kodenya.
    protected function daftar(array $ubah = [], bool $verifikasi = true): TestResponse
    {
        $isian = $ubah + [
            'nama_usaha' => 'Kedai Uji', 'nama' => 'Dimas Prasetyo', 'email' => 'dimas@contoh.test',
            'password' => 'sandirahasia', 'setuju' => '1',
        ];
        $respons = $this->post('/daftar', $isian);

        if ($verifikasi) {
            User::query()->where('email', strtolower(trim((string) $isian['email'])))
                ->whereNull('email_terverifikasi_pada')->update(['email_terverifikasi_pada' => now()]);
        }

        return $respons;
    }

    protected function pembayaran(string $referensi): Payment
    {
        return Payment::query()->withoutGlobalScope('tenant')->where('referensi_gateway', $referensi)->firstOrFail();
    }

    protected function terakhir(): Payment
    {
        return Payment::query()->withoutGlobalScope('tenant')->latest('id_pembayaran')->firstOrFail();
    }

    /** Midtrans berstatus tertentu lalu mengirim notifikasinya. */
    protected function notifikasi(Payment $payment, string $status = 'settlement', array $ubah = []): TestResponse
    {
        MidtransFake::set($payment->referensi_gateway, $status, $payment->jumlah);

        return $this->postJson('/webhook/midtrans', $ubah + MidtransFake::fixture('notification', $payment->referensi_gateway, $payment->jumlah, $status));
    }

    /** Owner dengan langganan aktif yang dibayar lewat alur sebenarnya. */
    protected function ownerAktif(string $namaPaket = 'Basic', string $email = 'dimas@contoh.test'): User
    {
        $this->daftar(['email' => $email, 'nama_usaha' => 'Usaha '.$email]);
        $this->post('/daftar/paket', ['id_paket' => $this->paket($namaPaket)->id_paket]);
        $this->notifikasi($this->terakhir())->assertOk();
        $this->assertSame(PaymentStatus::Dibayar, $this->terakhir()->status_pembayaran);
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return User::query()->where('email', $email)->firstOrFail();
    }

    protected function tenant(User $user): Tenant
    {
        return Tenant::query()->findOrFail($user->id_tenant);
    }
}
