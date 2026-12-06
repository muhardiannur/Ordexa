<?php

namespace Tests\Feature\Backend;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Mail\ActivationMail;
use App\Models\Menu;
use App\Models\Subscription;
use App\Models\Table;
use App\Models\User;
use App\Support\Format;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Mail;

/** Backend 1.7: T-13 Langganan & Tagihan. */
class SubscriptionPageTest extends BillingTestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->owner = $this->ownerAktif('Basic');
        $this->actingAs($this->owner);
    }

    // Kuota yang baru mendekati batas berwarna kuning, bukan merah.
    public function test_kuota_hampir_penuh_berwarna_kuning(): void
    {
        $this->isi(menu: 1, meja: 12);

        $this->get('/dashboard/langganan')->assertSee('Kuota meja hampir penuh.')->assertSee('text-warning-strong', false)->assertDontSee('text-error-strong', false);
    }

    // Kuota yang sudah mencapai batas disebut penuh dan berwarna merah.
    public function test_kuota_penuh_berwarna_merah(): void
    {
        $this->isi(menu: 1, meja: 15);

        $this->get('/dashboard/langganan')->assertSee('Kuota meja penuh. Paket Pro mendukung hingga 40 meja.')->assertSee('text-error-strong', false);
    }

    public function test_hanya_owner_yang_bisa_membuka(): void
    {
        $this->get('/dashboard/langganan')->assertOk()->assertSee('Langganan &amp; Tagihan', false);
        $this->actingAs(User::factory()->superAdmin()->create())->get('/dashboard/langganan')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard/langganan')->assertRedirect(route('login'));
    }

    public function test_menampilkan_paket_pemakaian_dan_tagihan(): void
    {
        $this->isi(menu: 12, meja: 12);

        $this->get('/dashboard/langganan')->assertOk()
            ->assertSee('Basic')->assertSee('Aktif sampai '.Format::tanggal(today()->addMonthNoOverflow()->subDay()))
            ->assertSee('12 dari 50 menu')->assertSee('12 dari 15 meja')
            ->assertSee('Kuota meja hampir penuh. Paket Pro mendukung hingga 40 meja.')
            ->assertSee('Tidak bisa dipilih: ada 12 meja aktif, Starter maks. 8 meja.')
            ->assertSee('/dashboard/langganan/bukti/', false)
            ->assertDontSee('Bayar Langganan');
    }

    public function test_perpanjang_menyambung_periode_dan_tidak_mengirim_email_aktivasi_lagi(): void
    {
        $akhirLama = $this->berjalan()->tanggal_berakhir;

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang'])->assertRedirect(route('subscription.index'));
        $payment = $this->terakhir();
        $sukses = route('subscription.index', ['lunas' => $payment->id_pembayaran], absolute: false);

        $this->get('/dashboard/langganan')->assertSee('Perpanjang Basic')->assertSee($payment->referensi_gateway)
            ->assertSee(str_replace('/', '\/', $sukses), false);
        $this->getJson(route('payment.status', $payment->id_pembayaran))->assertExactJson(['status' => 'menunggu']);

        $this->notifikasi($payment)->assertOk();

        $baru = $this->berjalan();
        $this->assertTrue($baru->tanggal_mulai->isSameDay($akhirLama->copy()->addDay()));
        $this->assertSame(1, $this->semua()->where('status', SubscriptionStatus::Aktif)->count());
        $this->get($sukses)->assertOk()->assertSee('Langganan diperpanjang')
            ->assertSee('Paket Basic aktif sampai '.Format::tanggal($baru->tanggal_berakhir).'.');
        Mail::assertQueued(ActivationMail::class, 1);
    }

    public function test_ganti_paket_mulai_hari_ini_setelah_lunas(): void
    {
        $pro = $this->paket('Pro');
        $this->travel(1)->days();

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'ganti', 'id_paket' => $pro->id_paket])->assertSessionHasNoErrors();
        $payment = $this->terakhir();
        $this->get('/dashboard/langganan')->assertSee('Ganti ke Pro · 1 bulan');

        // Belum lunas: paket lama tetap berlaku.
        $this->assertSame($this->paket('Basic')->id_paket, $this->berjalan()->id_paket);

        $this->notifikasi($payment)->assertOk();

        $this->assertSame($pro->id_paket, $this->berjalan()->id_paket);
        $this->assertTrue($this->berjalan()->tanggal_mulai->isToday());
        $this->assertSame($pro->id_paket, $this->tenant($this->owner)->id_paket);
        $this->get('/dashboard/langganan?lunas='.$payment->id_pembayaran)
            ->assertSee('Paket Pro sudah aktif')->assertSee('Batas meja naik menjadi 40 dan menu tanpa batas.')
            ->assertSee('Paket Pro · aktif')
            ->assertSee('Semua batas paket Pro berlaku sampai '.Format::tanggal($this->berjalan()->tanggal_berakhir).'.');
    }

    public function test_pilihan_paket_yang_tidak_sah_ditolak(): void
    {
        $this->isi(menu: 0, meja: 12);

        foreach ([
            [['aksi' => 'ganti'], 'id_paket', 'Pilih paket yang berbeda dari paket saat ini.'],
            [['aksi' => 'ganti', 'id_paket' => $this->paket('Basic')->id_paket], 'id_paket', 'Pilih paket yang berbeda dari paket saat ini.'],
            [['aksi' => 'ganti', 'id_paket' => $this->paket('Starter')->id_paket], 'id_paket', 'Tidak bisa dipilih: ada 12 meja aktif, Starter maks. 8 meja.'],
            [['aksi' => 'ganti', 'id_paket' => 999], 'id_paket', 'Paket ini sudah tidak tersedia. Pilih paket lain.'],
        ] as [$isian, $kunci, $pesan]) {
            $this->post('/dashboard/langganan/bayar/qris', $isian)->assertSessionHasErrors([$kunci => $pesan]);
        }

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'hapus'])->assertSessionHasErrors('aksi');
        $this->assertSame(1, $this->semua()->count());
    }

    public function test_paket_saat_ini_yang_dinonaktifkan_tetap_bisa_diperpanjang(): void
    {
        $this->paket('Basic')->update(['status_paket' => 'nonaktif']);

        $this->get('/dashboard/langganan')->assertSee('Paket saat ini')->assertSee('Basic');
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang'])->assertSessionHasNoErrors();
        $this->assertSame('LGN-0002-1', $this->terakhir()->referensi_gateway);
    }

    public function test_langganan_berakhir_bisa_diaktifkan_lagi(): void
    {
        $this->berjalan()->update(['status' => SubscriptionStatus::Berakhir, 'tanggal_mulai' => today()->subMonths(2), 'tanggal_berakhir' => today()->subMonth()]);

        $this->get('/dashboard/langganan')->assertOk()->assertSee('Dasbor dibatasi sampai langganan diperpanjang.');
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
        $this->notifikasi($this->terakhir());

        $this->assertTrue($this->berjalan()->tanggal_mulai->isToday());
        $this->assertSame(SubscriptionStatus::Aktif, $this->berjalan()->status);
    }

    public function test_dua_lunas_untuk_pembelian_yang_sama_menambah_periode(): void
    {
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
        $pertama = $this->terakhir();
        $this->travel(11)->minutes();
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
        $kedua = $this->terakhir();
        $this->assertSame($pertama->id_pesanan_atau_langganan, $kedua->id_pesanan_atau_langganan);

        $this->notifikasi($kedua);
        $akhir = $this->berjalan()->tanggal_berakhir;
        $this->notifikasi($pertama);

        $this->assertTrue($this->berjalan()->tanggal_berakhir->greaterThan($akhir->copy()->addDays(26)));
        $this->assertSame(PaymentStatus::Dibayar, $this->pembayaran($pertama->referensi_gateway)->status_pembayaran);
    }

    public function test_riwayat_dipaginasi_tujuh_dan_hanya_yang_lunas(): void
    {
        foreach (range(1, 7) as $i) {
            $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
            $this->notifikasi($this->terakhir());
        }
        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
        $menunggu = $this->terakhir();
        // Membuka halaman sekali menghabiskan flash modal QRIS dari tombol bayar.
        $this->get('/dashboard/langganan');

        $this->get('/dashboard/langganan?lunas='.$menunggu->id_pembayaran)
            ->assertSee('Menampilkan 1-7 dari 8 tagihan')
            ->assertDontSee('lunas=', false)
            ->assertDontSee('Langganan diperpanjang');
        $this->get('/dashboard/langganan?page=2')->assertSee('Menampilkan 8-8 dari 8 tagihan');
    }

    public function test_unduh_bukti_berupa_pdf_milik_sendiri_saja(): void
    {
        $payment = $this->terakhir();
        $url = route('subscription.receipt', $payment->id_pembayaran);

        $balasan = $this->get($url)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="bukti-'.$payment->referensi_gateway.'.pdf"');
        $isi = $balasan->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $isi);
        $this->assertStringContainsString('Rp149.000', $isi);
        $this->assertStringContainsString($payment->referensi_gateway, $isi);
        // Posisi tabel xref harus tepat supaya pembaca PDF mau membukanya.
        preg_match('/startxref\n(\d+)\n/', $isi, $cocok);
        $this->assertSame('xref', substr($isi, (int) $cocok[1], 4));

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang']);
        $this->get(route('subscription.receipt', $this->terakhir()->id_pembayaran))->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $lain = $this->ownerAktif('Starter', 'sari@contoh.test');
        $this->actingAs($lain)->get($url)->assertNotFound();
        $this->getJson(route('payment.status', $payment->id_pembayaran))->assertNotFound();
        $this->get('/dashboard/langganan?lunas='.$payment->id_pembayaran)->assertDontSee($payment->referensi_gateway);
    }

    public function test_owner_ditangguhkan_tidak_bisa_membayar(): void
    {
        $this->tenant($this->owner)->forceFill(['status' => TenantStatus::Ditangguhkan])->save();

        $this->post('/dashboard/langganan/bayar/qris', ['aksi' => 'perpanjang'])->assertRedirect(route('login'));
        $this->assertSame(1, $this->semua()->count());
    }

    private function semua()
    {
        return Subscription::query()->withoutGlobalScopes()->where('id_tenant', $this->owner->id_tenant)->get();
    }

    private function berjalan(): Subscription
    {
        return app(TenantContext::class)->run($this->owner->id_tenant, fn () => Subscription::terkini());
    }

    private function isi(int $menu, int $meja): void
    {
        app(TenantContext::class)->run($this->owner->id_tenant, function () use ($menu, $meja): void {
            for ($i = 1; $i <= $menu; $i++) {
                Menu::query()->create(['nama_menu' => "Menu {$i}", 'kategori' => 'Kopi', 'harga' => 1000]);
            }
            for ($i = 1; $i <= $meja; $i++) {
                Table::query()->create(['nomor_meja' => "Meja {$i}", 'kode_qr' => "uji{$this->owner->id_tenant}x{$i}"]);
            }
        });
    }
}
