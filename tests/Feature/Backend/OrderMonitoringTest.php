<?php

namespace Tests\Feature\Backend;

use App\Enums\PosSyncStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Notifications\MenuUnmappedNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderSyncFailedNotification;
use Illuminate\Support\Facades\Artisan;

/** Sprint 4.3: kirim ulang manual, pembaruan otomatis T-02, dan notifikasi T-15. */
class OrderMonitoringTest extends PosSyncTestCase
{
    private function sebagaiOwner(?User $owner = null): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs(($owner ?? $this->pemilik)->fresh());
    }

    // Pesanan QRIS lunas yang gagal terkirim karena POS menolak.
    private function pesananGagal(): Order
    {
        $this->pawoonGagal(400);
        $pesanan = $this->pesanQrisLunas();
        $this->assertSame(PosSyncStatus::Gagal, $pesanan->status_sinkron_pos);

        return $pesanan;
    }

    public function test_kirim_ulang_mengirim_satu_kali_dan_pesanan_menjadi_berhasil(): void
    {
        $pesanan = $this->pesananGagal();
        $this->pawoon('/orders', null);
        $this->posBerisi([]);

        $this->sebagaiOwner();
        $this->post("/dashboard/pesanan/{$pesanan->id_pesanan}/kirim-ulang")
            ->assertRedirect()->assertSessionHas('toast.variant', 'success');

        $this->assertSame(PosSyncStatus::Berhasil, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_kirim_ulang_yang_gagal_lagi_tidak_diulang_otomatis(): void
    {
        $pesanan = $this->pesananGagal();
        $sebelum = count($this->permintaan('POST', '/orders'));

        $this->pawoonGagal(503);
        $this->sebagaiOwner();
        $this->post("/dashboard/pesanan/{$pesanan->id_pesanan}/kirim-ulang");

        // Satu percobaan saja, lalu kembali Gagal.
        $this->assertSame($sebelum + 1, count($this->permintaan('POST', '/orders')));
        $this->assertSame(PosSyncStatus::Gagal, $this->segar($pesanan)->status_sinkron_pos);
    }

    public function test_kirim_ulang_ditolak_bila_pesanan_tidak_gagal(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $sebelum = count($this->permintaan('POST', '/orders'));

        $this->sebagaiOwner();
        $this->post("/dashboard/pesanan/{$pesanan->id_pesanan}/kirim-ulang")->assertSessionHas('toast.variant', 'info');

        $this->assertSame($sebelum, count($this->permintaan('POST', '/orders')));
    }

    public function test_kirim_ulang_pesanan_tenant_lain_tidak_ditemukan(): void
    {
        $pesanan = $this->pesananGagal();
        [$lain] = $this->bukaToko('lain@contoh.test', 'mejalain');

        $this->sebagaiOwner($lain);
        $this->post("/dashboard/pesanan/{$pesanan->id_pesanan}/kirim-ulang")->assertNotFound();
    }

    public function test_pembaruan_otomatis_mengembalikan_json_tanpa_menandai_dilihat(): void
    {
        $pesanan = $this->pesananGagal();

        $this->sebagaiOwner();
        $r = $this->getJson('/dashboard/pesanan/pembaruan?tab=gagal')->assertOk();

        $r->assertJsonStructure(['tabs', 'total', 'halaman', 'koneksi_gagal', 'html' => ['banner', 'tab', 'tabel']]);
        $this->assertSame(1, $r->json('total'));
        // Bagian HTML siap pakai memuat baris dan banner B-03.
        $this->assertStringContainsString($pesanan->kode_pesanan, $r->json('html.tabel'));
        $this->assertStringContainsString('gagal terkirim ke POS', $r->json('html.banner'));
        $this->assertNull(session('terakhir_buka_pesanan'));
    }

    public function test_pesanan_lunas_mengirim_notifikasi_ke_owner(): void
    {
        $this->pesanQrisLunas();

        $this->assertSame(1, $this->pemilik->fresh()->notifications()->where('type', NewOrderNotification::class)->count());
    }

    public function test_gagal_terkirim_mengirim_notifikasi_ke_owner(): void
    {
        $this->pesananGagal();

        $this->assertSame(1, $this->pemilik->fresh()->notifications()->where('type', OrderSyncFailedNotification::class)->count());
    }

    public function test_panel_notifikasi_membuka_dan_menandai_dibaca(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $r = $this->getJson('/dashboard/notifikasi')->assertOk();
        $this->assertSame(1, $r->json('belum_dibaca'));
        $this->get($r->json('notifikasi.0.url'))->assertRedirect();

        $this->assertSame(0, $this->pemilik->fresh()->unreadNotifications()->count());
    }

    public function test_tandai_semua_dibaca(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->post('/dashboard/notifikasi/baca')->assertRedirect();

        $this->assertSame(0, $this->pemilik->fresh()->unreadNotifications()->count());
    }

    public function test_notifikasi_akun_lain_tidak_bisa_dibuka(): void
    {
        $this->pesanQrisLunas();
        $id = $this->pemilik->fresh()->notifications()->value('id');
        [$lain] = $this->bukaToko('lain@contoh.test', 'mejalain');

        $this->sebagaiOwner($lain);
        $this->get("/dashboard/notifikasi/{$id}")->assertNotFound();
    }

    public function test_pengingat_menu_belum_terhubung_hanya_bila_ada_yang_belum(): void
    {
        Artisan::call('ordexa:ingatkan-menu-belum-terhubung');
        $this->assertSame(0, $this->pemilik->fresh()->notifications()->where('type', MenuUnmappedNotification::class)->count());

        $this->sebagai($this->pemilik, fn () => Menu::query()->create(['nama_menu' => 'Roti Bakar', 'kategori' => 'Makanan', 'harga' => 15000, 'tersedia' => true]));
        Artisan::call('ordexa:ingatkan-menu-belum-terhubung');

        $this->assertSame(1, $this->pemilik->fresh()->notifications()->where('type', MenuUnmappedNotification::class)->count());
    }
}
