<?php

namespace Tests\Feature\Backend;

use App\Enums\SubscriptionStatus;
use App\Models\PosIntegration;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use App\Support\PenandaLangganan;
use Illuminate\Support\Facades\Mail;

/** Masa coba gratis 14 hari: mulai saat akun aktif, satu kali per outlet, lalu dilanjutkan dengan membayar. */
class TrialTest extends Sprint2TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    // Owner baru yang memilih masa coba di P-03, sudah masuk.
    private function pencoba(string $email = 'coba@contoh.test'): User
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->daftar(['email' => $email, 'nama_usaha' => 'Usaha '.$email]);
        $this->post('/daftar/paket', ['id_paket' => 'coba'])->assertSessionHasNoErrors();
        $this->flushSession();
        $owner = User::query()->where('email', $email)->firstOrFail();
        $this->actingAs($owner);

        return $owner;
    }

    private function langganan(User $owner): Subscription
    {
        return $this->sebagai($owner, fn () => Subscription::terkini());
    }

    // 14 hari dihitung sejak akun aktif, dan menghubungkan POS tidak mengulangnya.
    public function test_dihitung_sejak_akun_aktif_dan_tidak_diulang(): void
    {
        $owner = $this->pencoba();
        $akhir = $this->langganan($owner)->tanggal_berakhir;
        $this->assertTrue($akhir->isSameDay(today()->addDays(14)));
        $this->get('/dashboard/menu')->assertSeeText('Masa coba gratis, sisa 14 hari')->assertSee('Pilih paket');

        $this->travel(4)->days();
        $this->sambungkanPos($owner);
        $this->assertTrue($this->langganan($owner)->tanggal_berakhir->isSameDay($akhir));
        $this->get('/dashboard/langganan?pilih=1')->assertOk()->assertSee('10 hari lagi')->assertSee('Pilih Paket')->assertDontSee('>Perpanjang<', false);
    }

    // Akun kedua dengan outlet yang sama ditolak dan POS-nya tidak tersimpan; setelah membayar boleh.
    public function test_satu_outlet_hanya_bisa_mencoba_sekali(): void
    {
        config(['pawoon.fake' => false]);
        $this->sambungkanPos($this->pencoba('satu@contoh.test'));
        $kedua = $this->pencoba('dua@contoh.test');

        $this->post('/dashboard/pos/kredensial', ['application_id' => self::APP_ID, 'secret_key' => self::SECRET]);
        $this->post('/dashboard/pos/pengaturan', $this->isianPengaturan())->assertSessionHasErrors('id_outlet');
        $this->assertNull($this->sebagai($kedua, fn () => PosIntegration::query()->first()));
        $this->assertNull($this->langganan($kedua)->outlet_coba);

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'ganti', 'id_paket' => $this->paket('Starter')->id_paket]);
        $this->notifikasi($this->terakhir())->assertOk();
        $this->post('/dashboard/pos/pengaturan', $this->isianPengaturan())->assertSessionHasNoErrors();
    }

    // Membayar di tengah masa coba: paket apa pun mulai hari ini dan sisa harinya ditambahkan.
    public function test_bayar_lebih_awal_menambahkan_sisa_hari(): void
    {
        foreach (['Basic', 'Pro'] as $nama) {
            $owner = $this->pencoba(strtolower($nama).'@contoh.test');
            $this->sambungkanPos($owner);
            $this->travel(4)->days();

            $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'ganti', 'id_paket' => $this->paket($nama)->id_paket])->assertSessionHasNoErrors();
            $payment = $this->terakhir();
            $this->notifikasi($payment)->assertOk();

            $langganan = $this->langganan($owner);
            $this->assertFalse($langganan->masa_coba);
            $this->assertSame($this->paket($nama)->id_paket, $langganan->id_paket);
            $this->assertTrue($langganan->tanggal_mulai->isToday());
            $this->assertTrue($langganan->tanggal_berakhir->isSameDay(today()->addMonthNoOverflow()->subDay()->addDays(10)));
            $this->get('/dashboard/langganan?lunas='.$payment->id_pembayaran)->assertSee("Paket {$nama} sudah aktif")->assertDontSee('Masa coba gratis');
        }
    }

    // Habis tanpa bayar: diingatkan, lalu dasbor langsung terkunci ke halaman Langganan.
    public function test_habis_diingatkan_lalu_terkunci_dan_bisa_membayar(): void
    {
        $owner = $this->pencoba();
        $this->sambungkanPos($owner);
        $akhir = $this->langganan($owner)->tanggal_berakhir;

        $this->travelTo($akhir->copy()->subDays(7)->addHours(2));
        $this->artisan('ordexa:periksa-langganan');
        $judul = $owner->notifications()->sole()->data;
        $this->assertStringStartsWith('Masa coba gratis berakhir', $judul['judul']);
        $this->assertStringStartsWith('Pilih paket', $judul['keterangan']);

        // Hari terakhir ditulis apa adanya, bukan "0 hari lagi".
        $this->travelTo($akhir->copy()->addHours(2));
        $this->get('/dashboard/langganan')->assertOk()->assertSee('· berakhir hari ini')->assertDontSee('0 hari lagi');

        // Sehari sesudahnya langsung berakhir tanpa masa tenggang, dan Owner dikabari sekali.
        $this->travelTo($akhir->copy()->addDay()->addHours(2));
        $this->artisan('ordexa:periksa-langganan');
        $this->artisan('ordexa:periksa-langganan');
        $this->assertSame(SubscriptionStatus::Berakhir, $this->langganan($owner)->status);
        $this->assertSame(1, $owner->notifications()->get()->where('data.judul', 'Masa coba gratis sudah berakhir')->count());
        $this->get('/dashboard/menu')->assertRedirect(route('subscription.index'))
            ->assertSessionHas('toast.message', 'Masa coba gratis sudah berakhir. Pilih paket untuk membuka halaman lain.');
        $this->get('/dashboard/langganan')->assertOk()->assertSeeText('Masa coba gratis sudah berakhir')->assertSee('Pilih Paket');

        // Sudah lewat, jadi tidak ada sisa hari yang ditambahkan.
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'ganti', 'id_paket' => $this->paket('Basic')->id_paket])->assertSessionHasNoErrors();
        $this->notifikasi($this->terakhir())->assertOk();
        $this->assertTrue($this->langganan($owner)->tanggal_berakhir->isSameDay(today()->addMonthNoOverflow()->subDay()));
        $this->get('/dashboard/menu')->assertOk();
    }

    // Tenant yang sudah berlangganan tidak bisa kembali ke masa coba, dan Super Admin melihatnya sebagai masa coba.
    public function test_hanya_sekali_dan_terlihat_super_admin(): void
    {
        $owner = $this->owner('Basic', pos: false);
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'ganti', 'id_paket' => 'coba'])->assertSessionHasErrors('id_paket');
        // Paket berbayar bukan masa coba: penandanya berupa sisa paket, bukan ajakan Pilih paket.
        $this->assertFalse(PenandaLangganan::penanda($this->langganan($owner))['coba']);

        $pencoba = $this->pencoba();
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->superAdmin()->create());
        $this->get('/admin/tenant')->assertOk()->assertSee('Masa coba');
        $this->get('/admin/tenant/'.$pencoba->id_tenant)->assertOk()->assertSee('masa coba gratis')->assertSee(\App\Support\Format::tanggal(today()->addDays(14)));
    }
}
