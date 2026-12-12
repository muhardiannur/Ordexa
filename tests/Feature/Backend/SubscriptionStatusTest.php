<?php

namespace Tests\Feature\Backend;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\SubscriptionReminderNotification;
use App\Support\StatusToko;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

/** Sprint 4.5: CheckSubscriptionStatus, masa tenggang, dan pembatasan akses saat Berakhir. */
class SubscriptionStatusTest extends CustomerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Carbon::setTestNow('2026-12-10 12:00:00');
    }

    // Atur langganan tenant uji: status dan tanggal berakhir.
    private function atur(string $berakhir, SubscriptionStatus $status = SubscriptionStatus::Aktif): Subscription
    {
        return $this->sebagai($this->pemilik, function () use ($berakhir, $status): Subscription {
            $l = Subscription::query()->firstOrFail();
            $l->update(['status' => $status, 'tanggal_berakhir' => $berakhir]);

            return $l->fresh();
        });
    }

    private function statusLangganan(): SubscriptionStatus
    {
        return $this->sebagai($this->pemilik, fn () => Subscription::query()->firstOrFail()->status);
    }

    private function jalankan(): void
    {
        Artisan::call('ordexa:periksa-langganan');
    }

    private function pengingat(): int
    {
        return $this->pemilik->fresh()->notifications()->where('type', SubscriptionReminderNotification::class)->count();
    }

    public function test_hari_terakhir_langganan_masih_aktif(): void
    {
        $this->atur('2026-12-10');
        $this->jalankan();

        $this->assertSame(SubscriptionStatus::Aktif, $this->statusLangganan());
    }

    public function test_sehari_setelah_berakhir_masuk_masa_tenggang_dan_owner_diingatkan(): void
    {
        $this->atur('2026-12-09');
        $this->jalankan();

        $this->assertSame(SubscriptionStatus::MasaTenggang, $this->statusLangganan());
        $this->assertSame(1, $this->pengingat());
        $this->assertStringEndsWith('masa_tenggang', $this->pemilik->fresh()->notifications()->first()->data['kunci']);
    }

    public function test_masa_tenggang_tiga_hari_lalu_berakhir(): void
    {
        // Berakhir 7 Des: tenggang sampai 10 Des.
        $this->atur('2026-12-07', SubscriptionStatus::MasaTenggang);
        $this->jalankan();
        $this->assertSame(SubscriptionStatus::MasaTenggang, $this->statusLangganan());

        Carbon::setTestNow('2026-12-11 01:00:00');
        $this->jalankan();
        $this->assertSame(SubscriptionStatus::Berakhir, $this->statusLangganan());
    }

    public function test_pengingat_tujuh_hari_sebelum_berakhir_hanya_sekali(): void
    {
        $this->atur('2026-12-17');
        $this->jalankan();
        $this->jalankan();

        $this->assertSame(1, $this->pengingat());
        $this->assertSame(SubscriptionStatus::Aktif, $this->statusLangganan());
        // Email pengingat ditujukan ke Owner.
        $surat = (new SubscriptionReminderNotification(SubscriptionReminderNotification::AKAN_BERAKHIR, 1, Carbon::parse('2026-12-17'), Carbon::parse('2026-12-20')))->toMail($this->pemilik);
        $this->assertTrue($surat->hasTo($this->pemilik->email));
    }

    public function test_belum_masuk_jendela_pengingat_tidak_mengirim(): void
    {
        $this->atur('2026-12-18');
        $this->jalankan();

        $this->assertSame(0, $this->pengingat());
    }

    public function test_tenant_ditangguhkan_tidak_diingatkan_tetapi_statusnya_tetap_dievaluasi(): void
    {
        $this->atur('2026-12-09');
        Tenant::query()->whereKey($this->toko->id_tenant)->update(['status' => TenantStatus::Ditangguhkan]);
        $this->jalankan();

        $this->assertSame(SubscriptionStatus::MasaTenggang, $this->statusLangganan());
        $this->assertSame(0, $this->pengingat());
    }

    public function test_langganan_menunggu_tidak_disentuh(): void
    {
        $this->atur('2026-11-01', SubscriptionStatus::Menunggu);
        $this->jalankan();

        $this->assertSame(SubscriptionStatus::Menunggu, $this->statusLangganan());
    }

    public function test_berakhir_hanya_membuka_t13_dan_selainnya_dialihkan(): void
    {
        $this->atur('2026-12-01', SubscriptionStatus::Berakhir);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh());

        $this->get('/dashboard/menu/baru')->assertRedirect('/dashboard/langganan');
        $this->get('/dashboard/pesanan')->assertRedirect('/dashboard/langganan');
        $this->get('/dashboard/langganan')->assertOk();
        $this->getJson('/dashboard/notifikasi')->assertOk();
    }

    public function test_masa_tenggang_dasbor_tetap_penuh_dan_t13_memuat_akhir_tenggang(): void
    {
        $this->atur('2026-12-08', SubscriptionStatus::MasaTenggang);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh());

        $this->get('/dashboard/menu')->assertOk();
        $t13 = $this->get('/dashboard/langganan')->assertOk();

        $this->assertSame('2026-12-11', $t13->viewData('subscription')['akhir_tenggang']->toDateString());
    }

    public function test_customer_melihat_toko_nonaktif_saat_langganan_berakhir(): void
    {
        $this->atur('2026-12-01', SubscriptionStatus::Berakhir);

        $this->assertSame(StatusToko::NONAKTIF, $this->sebagai($this->pemilik, fn () => StatusToko::kendala($this->toko->fresh())['jenis']));
    }

    public function test_dashboard_menampilkan_langganan_di_perlu_tindakan(): void
    {
        $this->atur('2026-12-12');
        Tenant::query()->whereKey($this->toko->id_tenant)->update(['setup_selesai_pada' => now()]);
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::query()->findOrFail($this->pemilik->id_pengguna));

        $kunci = array_column($this->get('/dashboard')->assertOk()->viewData('perluTindakan'), 'kunci');

        $this->assertContains('langganan_akan_berakhir', $kunci);
    }
}
