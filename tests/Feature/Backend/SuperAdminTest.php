<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\StatusToko;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;

/** Sprint 4.6: S-01 sampai S-04, aksi status tenant, dan pengelolaan paket. */
class SuperAdminTest extends CustomerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 12:00:00');
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    // Tenant lain dengan paket Basic, siap diuji aksinya.
    private function tenantLain(string $nama = 'Warung Bu Tini', TenantStatus $status = TenantStatus::Aktif): Tenant
    {
        $this->app['auth']->forgetGuards();
        $owner = $this->owner('Basic', strtolower(str_replace(' ', '', $nama)).'@contoh.test', pos: false);
        $t = Tenant::query()->findOrFail($owner->id_tenant);
        $t->forceFill(['nama_usaha' => $nama, 'status' => $status])->save();
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->superAdmin()->create());

        return $t->fresh();
    }

    private function langganan(Tenant $t, string $berakhir, SubscriptionStatus $status): void
    {
        Subscription::query()->withoutGlobalScopes()->where('id_tenant', $t->id_tenant)->update(['tanggal_berakhir' => $berakhir, 'status' => $status]);
    }

    public function test_daftar_tenant_dipaginasi_tujuh_dan_memuat_langganan(): void
    {
        foreach (range(1, 8) as $n) {
            $this->tenantLain("Usaha Nomor {$n}");
        }

        $r = $this->get('/admin/tenant')->assertOk();

        // Satu tenant bawaan setUp ditambah delapan.
        $this->assertSame(9, $r->viewData('tenant')->total());
        $this->assertCount(7, $r->viewData('tenant')->items());
        $this->assertSame(SubscriptionStatus::Aktif, $r->viewData('tenant')->items()[0]['langganan']);
        $this->assertSame(9, $r->viewData('tabs')['semua']['jumlah']);
    }

    public function test_tab_pencarian_dan_filter_paket(): void
    {
        $this->tenantLain('Warung Bu Tini', TenantStatus::Ditangguhkan);
        $this->tenantLain('Kedai Rimbun');

        $this->assertSame(1, $this->get('/admin/tenant?tab=ditangguhkan')->viewData('tenant')->total());
        $this->assertSame(1, $this->get('/admin/tenant?q=rimbun')->viewData('tenant')->total());
        // Pencarian lewat email Owner.
        $this->assertSame(1, $this->get('/admin/tenant?q=warungbutini%40')->viewData('tenant')->total());
        // Karakter pola dianggap huruf biasa.
        $this->assertSame(0, $this->get('/admin/tenant?q=%25')->viewData('tenant')->total());
        $this->assertSame(0, $this->get('/admin/tenant?paket=999999')->viewData('tenant')->total());
    }

    public function test_detail_tenant_tanpa_data_pos_dan_tanpa_ganti_paket(): void
    {
        $t = $this->tenantLain();

        $r = $this->get("/admin/tenant/{$t->id_tenant}")->assertOk();

        $this->assertSame('Warung Bu Tini', $r->viewData('tenant')['nama']);
        $this->assertSame('Basic', $r->viewData('langganan')['paket']);
        $this->assertSame(['tangguhkan', 'nonaktifkan'], $r->viewData('aksi'));
        // Tidak ada kunci integrasi POS atau kredensial yang dikirim ke view.
        $json = json_encode($r->viewData('tenant')).json_encode($r->viewData('langganan'));
        foreach (['secret', 'application_id', 'access_token', 'outlet', 'pos'] as $kata) {
            $this->assertStringNotContainsString($kata, strtolower($json));
        }
        $this->get('/admin/tenant/999999')->assertNotFound();
    }

    public function test_aksi_status_mengikuti_tabel_dan_menyimpan_alasan(): void
    {
        $t = $this->tenantLain();

        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'tangguhkan', 'alasan' => 'Tunggakan tagihan'])
            ->assertRedirect()->assertSessionHas('toast.message', $t->nama_usaha.' ditangguhkan');
        $this->assertSame(TenantStatus::Ditangguhkan, $t->fresh()->status);
        $this->assertSame('Tunggakan tagihan', $t->fresh()->catatan);

        // Ditangguhkan boleh langsung dinonaktifkan.
        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'nonaktifkan'])->assertSessionHas('toast.message', $t->nama_usaha.' dinonaktifkan');
        $this->assertSame(TenantStatus::Nonaktif, $t->fresh()->status);

        // Nonaktif hanya bisa diaktifkan kembali.
        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'tangguhkan'])->assertSessionHas('toast.variant', 'error');
        $this->assertSame(TenantStatus::Nonaktif, $t->fresh()->status);

        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'aktifkan'])->assertSessionHas('toast.message', $t->nama_usaha.' aktif kembali');
        $this->assertSame(TenantStatus::Aktif, $t->fresh()->status);
    }

    public function test_aksi_tidak_dikenal_ditolak_dan_alasan_dibatasi(): void
    {
        $t = $this->tenantLain();

        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'hapus'])->assertSessionHasErrors('aksi');
        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'tangguhkan', 'alasan' => str_repeat('a', 501)])->assertSessionHasErrors('alasan');
        $this->assertSame(TenantStatus::Aktif, $t->fresh()->status);
    }

    public function test_tenant_menunggu_pembayaran_tidak_punya_aksi(): void
    {
        $t = $this->tenantLain('Calon Usaha', TenantStatus::MenungguPembayaran);

        $this->assertSame([], $this->get("/admin/tenant/{$t->id_tenant}")->viewData('aksi'));
        $this->patch("/admin/tenant/{$t->id_tenant}/status", ['aksi' => 'aktifkan'])->assertSessionHas('toast.variant', 'error');
        $this->assertSame(TenantStatus::MenungguPembayaran, $t->fresh()->status);
    }

    public function test_tenant_ditangguhkan_tidak_bisa_membuka_dasbor_dan_toko_nonaktif(): void
    {
        $this->patch("/admin/tenant/{$this->toko->id_tenant}/status", ['aksi' => 'tangguhkan']);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh())->get('/dashboard/menu')->assertRedirect('/masuk');
        $this->assertSame(StatusToko::NONAKTIF, StatusToko::kendala($this->toko->fresh())['jenis']);
    }

    public function test_hanya_super_admin_yang_masuk(): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh());

        foreach (['/admin', '/admin/tenant', '/admin/paket'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch("/admin/tenant/{$this->toko->id_tenant}/status", ['aksi' => 'tangguhkan'])->assertForbidden();
        $this->post('/admin/paket', ['nama_paket' => 'X'])->assertForbidden();
    }

    public function test_ringkasan_menghitung_kpi_lintas_tenant_dan_periode(): void
    {
        $lain = $this->tenantLain();
        // Satu pesanan lunas di tiap tenant, satu di periode sebelumnya, satu belum lunas.
        foreach ([[$this->toko, '2026-12-09 10:00:00', OrderStatus::PesananDiterima], [$lain, '2026-12-10 10:00:00', OrderStatus::Selesai], [$this->toko, '2026-12-10 11:00:00', OrderStatus::MenungguPembayaran]] as $n => [$toko, $waktu, $status]) {
            app(TenantContext::class)->run($toko, fn () => Order::query()->create([
                'nomor_meja' => 'M1', 'kode_pesanan' => 'ODX-90'.$n, 'status_pesanan' => $status, 'email_customer' => 'a@b.test', 'total_harga' => 10000, 'waktu_dibuat' => $waktu,
            ]));
        }

        $r = $this->get('/admin?bulan=2026-12')->assertOk();
        $kpi = $r->viewData('kpi');

        $this->assertSame(2, $kpi['tenant_aktif']);
        $this->assertSame(2, $kpi['terdaftar']);
        $this->assertSame(2, $kpi['pesanan']);
        $this->assertCount(31, $r->viewData('pesananPerHari'));
        // Dua pembayaran paket Basic lunas dari pendaftaran dua tenant.
        $this->assertGreaterThan(0, $kpi['pendapatan_langganan']);
        // Isian bulan yang tidak valid atau di masa depan jatuh ke bulan ini.
        $this->assertSame('2026-12', $this->get('/admin?bulan=abc')->viewData('bulan'));
        $this->assertSame('2026-12', $this->get('/admin?bulan=2030-01')->viewData('bulan'));
    }

    public function test_perlu_perhatian_urut_dan_maksimal_empat(): void
    {
        // Tenant bawaan setUp dibuat jauh dari jatuh tempo supaya tidak ikut daftar.
        $this->langganan($this->toko, '2027-06-01', SubscriptionStatus::Aktif);
        $this->tenantLain('Tenant Tangguh', TenantStatus::Ditangguhkan);
        $teng = $this->tenantLain('Tenant Tenggang');
        $this->langganan($teng, '2026-12-08', SubscriptionStatus::MasaTenggang);
        $akan = $this->tenantLain('Tenant Akan');
        $this->langganan($akan, '2026-12-20', SubscriptionStatus::Aktif);
        $jauh = $this->tenantLain('Tenant Jauh');
        $this->langganan($jauh, '2027-06-01', SubscriptionStatus::Aktif);

        $daftar = $this->get('/admin')->assertOk()->viewData('perluPerhatian');

        $this->assertSame(['ditangguhkan', 'masa_tenggang', 'akan_berakhir'], array_column($daftar, 'alasan'));
        $this->assertLessThanOrEqual(4, count($daftar));
        $this->assertNotContains($jauh->id_tenant, array_column($daftar, 'id_tenant'));
    }

    public function test_ringkasan_tidak_kosong_bila_ada_tenant(): void
    {
        $this->assertFalse($this->get('/admin')->assertOk()->viewData('kosong'));
        $this->assertCount(1, $this->get('/admin')->viewData('terbaru'));
    }

    // ---------------- S-04 ----------------

    private function isian(array $ubah = []): array
    {
        return $ubah + ['nama_paket' => 'Premium', 'harga' => 99000, 'durasi' => 1, 'deskripsi' => 'Untuk toko besar', 'maks_menu' => '', 'maks_meja' => 30, 'laporan_penjualan' => 1, 'ekspor' => 1];
    }

    public function test_buat_paket_menyimpan_batas_fitur_dengan_pos_selalu_termasuk(): void
    {
        $this->post('/admin/paket', $this->isian())->assertRedirect('/admin/paket')->assertSessionHas('toast.message', 'Paket dibuat');

        $p = SubscriptionPlan::query()->where('nama_paket', 'Premium')->firstOrFail();
        $this->assertSame(PlanStatus::Aktif, $p->status_paket);
        $this->assertNull($p->maksMenu());
        $this->assertSame(30, $p->maksMeja());
        $this->assertTrue($p->punyaFitur('integrasi_pos'));
        $this->assertTrue($p->punyaFitur('laporan_penjualan'));
        $this->assertTrue($p->punyaFitur('ekspor'));
    }

    public function test_toggle_fitur_tidak_bisa_mematikan_integrasi_pos(): void
    {
        $this->post('/admin/paket', $this->isian(['nama_paket' => 'Hemat', 'laporan_penjualan' => 0, 'ekspor' => 0, 'integrasi_pos' => 0]));

        $p = SubscriptionPlan::query()->where('nama_paket', 'Hemat')->firstOrFail();
        $this->assertFalse($p->punyaFitur('laporan_penjualan'));
        $this->assertTrue($p->punyaFitur('integrasi_pos'));
    }

    public function test_validasi_paket(): void
    {
        $this->post('/admin/paket', $this->isian(['nama_paket' => '', 'harga' => -1, 'durasi' => 0, 'maks_meja' => 0]))
            ->assertSessionHasErrors(['nama_paket', 'harga', 'durasi', 'maks_meja']);
        $this->post('/admin/paket', $this->isian(['nama_paket' => 'Basic']))->assertSessionHasErrors('nama_paket');
        $this->assertSame(0, SubscriptionPlan::query()->where('nama_paket', 'Premium')->count());
    }

    public function test_ubah_paket_boleh_memakai_nama_sendiri_dan_tidak_menghapus_data_tenant(): void
    {
        $basic = SubscriptionPlan::query()->where('nama_paket', 'Basic')->firstOrFail();
        // Batas diturunkan di bawah pemakaian tenant: menu yang ada tetap tersimpan.
        $menuAda = app(TenantContext::class)->run($this->toko, fn () => Menu::query()->count());

        $this->put("/admin/paket/{$basic->id_paket}", $this->isian(['nama_paket' => 'Basic', 'maks_menu' => 1, 'harga' => 20000]))
            ->assertRedirect('/admin/paket')->assertSessionHas('toast.message', 'Paket diubah');

        $this->assertSame(20000, $basic->fresh()->harga);
        $this->assertSame(1, $basic->fresh()->maksMenu());
        $this->assertSame($menuAda, app(TenantContext::class)->run($this->toko, fn () => Menu::query()->count()));
        $this->put('/admin/paket/999999', $this->isian())->assertNotFound();
    }

    public function test_nonaktifkan_paket_menyaring_pilihan_tapi_tenant_tetap_berjalan(): void
    {
        $basic = SubscriptionPlan::query()->where('nama_paket', 'Basic')->firstOrFail();

        $this->patch("/admin/paket/{$basic->id_paket}/status")->assertSessionHas('toast.message', 'Paket dinonaktifkan');
        $this->assertSame(PlanStatus::Nonaktif, $basic->fresh()->status_paket);
        $this->assertNotContains($basic->id_paket, SubscriptionPlan::query()->aktif()->pluck('id_paket')->all());

        // Tenant pemakainya tetap punya langganan dan bisa memperpanjang paket yang sama.
        $this->assertSame($basic->id_paket, app(TenantContext::class)->run($this->toko, fn () => Subscription::terkini()->id_paket));

        $this->patch("/admin/paket/{$basic->id_paket}/status")->assertSessionHas('toast.message', 'Paket diaktifkan kembali');
        $this->assertSame(PlanStatus::Aktif, $basic->fresh()->status_paket);
    }

    public function test_daftar_paket_menghitung_tenant_pemakai(): void
    {
        $this->tenantLain();
        $basic = SubscriptionPlan::query()->where('nama_paket', 'Basic')->firstOrFail();

        $baris = collect($this->get('/admin/paket')->assertOk()->viewData('paket')->items())->firstWhere('id_paket', $basic->id_paket);

        $this->assertSame(2, $baris['tenant']);
    }

    // Sprint 4.5 frontend: S-01 dan S-02 memakai teks Figma.
    public function test_halaman_ringkasan_dan_daftar_tenant_memakai_teks_figma(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('Ringkasan Penggunaan')
            ->assertSee('Pantau tenant dan pesanan di seluruh platform.')
            ->assertSee('Tenant aktif')->assertSee('Pendapatan langganan')
            ->assertSee('Pesanan per hari')
            ->assertSee('Pendaftaran terbaru')
            ->assertDontSee('Halaman ini sedang disiapkan');

        $this->get('/admin/tenant')->assertOk()
            ->assertSee('Kelola tenant yang berlangganan Ordexa.')
            ->assertSee('Cari nama tenant atau email')
            ->assertSee('Semua paket')
            ->assertSee('Langganan berakhir')
            ->assertSee('Lihat detail')
            ->assertSee('Tangguhkan '.$this->toko->nama_usaha.'?')
            ->assertSee('Pembayaran langganan sedang diverifikasi ulang.')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }

    // S-03: judul kartu, statistik, dan tombol sesuai status.
    public function test_detail_tenant_memakai_teks_figma(): void
    {
        $this->get('/admin/tenant/'.$this->toko->id_tenant)->assertOk()
            ->assertSee($this->toko->nama_usaha)
            ->assertSee('Profil usaha')->assertSee('Langganan')
            ->assertSee('Menu aktif')->assertSee('Meja')
            ->assertSee('Riwayat langganan')
            ->assertSee('Status bayar')
            ->assertSee('Tangguhkan')->assertSee('Nonaktifkan')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }

    // S-04: kartu paket, drawer Buat dan Ubah Paket memakai teks Figma.
    public function test_halaman_paket_memakai_teks_figma(): void
    {
        $this->get('/admin/paket')->assertOk()
            ->assertSee('Atur paket, harga, dan batas fitur untuk tenant.')
            ->assertSee('Buat Paket')
            ->assertSee('Buat paket baru')
            ->assertSee('Tambah pilihan paket untuk calon tenant.')
            ->assertSee('Batas fitur')
            ->assertSee('Integrasi POS Pawoon')
            ->assertSee('Ubah Paket')
            ->assertSee('Maks. menu')->assertSee('Tanpa batas')
            ->assertSee('Ekspor laporan CSV/Excel')
            ->assertSee('Simpan Paket')
            ->assertSee('Perubahan harga berlaku saat tenant memperpanjang langganan berikutnya.')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }
}
