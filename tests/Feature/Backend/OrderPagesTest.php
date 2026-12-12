<?php

namespace Tests\Feature\Backend;

use App\Enums\PosSyncStatus;
use App\Models\Order;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\NewOrderNotification;

/** Sprint 4.1 frontend: tampilan T-02, T-03, T-10 mengikuti Figma (teks, aksi, dan state). */
class OrderPagesTest extends PosSyncTestCase
{
    private function sebagaiOwner(): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh());
    }

    public function test_t02_kosong_memakai_teks_figma(): void
    {
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan')->assertOk()
            ->assertSee('Pantau pesanan yang masuk. Pesanan dikelola oleh kasir.')
            // Tombol Riwayat Pesanan sudah tidak ada: T-10 digabung ke T-02.
            ->assertDontSee('Riwayat Pesanan')
            ->assertSee('Dari tanggal')->assertSee('Sampai tanggal')
            ->assertSee('Belum ada pesanan')
            ->assertSee('Pesanan dari QR meja akan muncul di sini secara langsung. Pastikan QR sudah terpasang di setiap meja.')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }

    public function test_t02_tab_gagal_kosong(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan?tab=gagal')->assertOk()
            ->assertSee('Tidak ada pesanan gagal terkirim')
            ->assertSee('Semua pesanan sudah diterima POS Pawoon.')
            ->assertDontSee('gagal terkirim ke POS setelah beberapa kali percobaan otomatis');
    }

    public function test_t02_baris_gagal_punya_banner_dan_menu_kirim_ulang(): void
    {
        $this->pawoonGagal(400);
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan')->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('1 pesanan gagal terkirim ke POS setelah beberapa kali percobaan otomatis. Kirim ulang atau input manual di kasir.')
            ->assertSee('Lihat pesanan')
            ->assertSee('Lihat detail '.$pesanan->kode_pesanan)
            ->assertSee('Terkirim ke POS')
            ->assertSee('Cari kode pesanan')
            ->assertSee('Semua meja')
            ->assertSee('Semua status POS');
    }

    public function test_t02_pesanan_berhasil_hanya_punya_lihat_detail(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan')->assertOk()->assertSee('Lihat detail')->assertDontSee('Kirim ulang ke POS');
    }

    public function test_t03_panel_memuat_data_tanpa_riwayat_status(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get("/dashboard/pesanan/{$pesanan->id_pesanan}")->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Waktu pesan')->assertSee('Email pelanggan')->assertSee('Pembayaran')
            // Metode dan status bayar dua baris terpisah.
            ->assertSee('Pembayaran')->assertSee('Status')->assertSee('Lunas')->assertDontSee('QRIS · Lunas')
            ->assertSee('Terkirim ke POS')->assertSee('Berhasil')->assertDontSee('Berhasil · #')->assertDontSee('trx-')
            ->assertSee('Item pesanan')->assertSee('Total')
            // Riwayat status tidak ditampilkan di panel.
            ->assertDontSee('Riwayat status')->assertDontSee('struk dapur tercetak di kasir')->assertDontSee('pesanan masuk ke Ordexa')
            ->assertDontSee('Ubah Status')->assertDontSee('Batalkan Pesanan');
    }

    // Panel T-03 selalu di atas daftar T-02 (T-10 sudah digabung), dengan tab dan filter yang sama.
    public function test_t03_halaman_belakang_adalah_daftar_t02(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get("/dashboard/pesanan/{$pesanan->id_pesanan}")->assertOk()
            ->assertSee('Pantau pesanan yang masuk')->assertSee('Item pesanan')
            ->assertViewHas('tutup', route('orders.index'));
        $this->get("/dashboard/pesanan/{$pesanan->id_pesanan}?asal=riwayat&dari=2026-12-01")->assertOk()
            ->assertViewHas('tutup', route('orders.index', ['dari' => '2026-12-01']));
        $this->get('/dashboard/pesanan/riwayat')->assertNotFound();
    }

    public function test_t03_baris_gagal_punya_tombol_kirim_ulang(): void
    {
        $this->pawoonGagal(400);
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get("/dashboard/pesanan/{$pesanan->id_pesanan}")->assertOk()->assertSee('Kirim ulang ke POS');
    }

    public function test_kirim_ulang_berhasil_memakai_toast_figma(): void
    {
        $this->pawoonGagal(400);
        $pesanan = $this->pesanQrisLunas();
        $this->pawoon('/orders', null);
        $this->posBerisi([]);
        $this->sebagaiOwner();

        $this->post("/dashboard/pesanan/{$pesanan->id_pesanan}/kirim-ulang")
            ->assertSessionHas('toast.message', "{$pesanan->kode_pesanan} berhasil dikirim ke POS");
        $this->assertSame(PosSyncStatus::Berhasil, Order::query()->withoutGlobalScopes()->find($pesanan->id_pesanan)->status_sinkron_pos);
    }

    // Kolom tanggal saling membatasi: Dari tidak melewati Sampai, Sampai tidak sebelum Dari.
    public function test_t02_kolom_tanggal_saling_membatasi(): void
    {
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan?dari=2026-12-05&sampai=2026-12-10')->assertOk()
            ->assertSee('max="2026-12-10"', false)->assertSee('min="2026-12-05"', false);
        // Rentang terbalik ditukar, jadi batasnya tetap berurutan.
        $this->get('/dashboard/pesanan?dari=2026-12-10&sampai=2026-12-05')->assertOk()
            ->assertSee('max="2026-12-10"', false)->assertSee('min="2026-12-05"', false);
    }

    // Ekspor CSV hanya ada di Laporan (T-09); halaman Pesanan tidak punya tombol atau rute ekspor.
    public function test_t02_tidak_punya_ekspor(): void
    {
        SubscriptionPlan::query()->whereKey($this->toko->id_paket)->update(['batas_fitur' => json_encode(['maks_menu' => 10, 'maks_meja' => 5, 'integrasi_pos' => true, 'ekspor' => true])]);
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard/pesanan')->assertOk()->assertDontSee('Ekspor CSV');
        $this->get('/dashboard/pesanan/ekspor')->assertNotFound();
    }

    public function test_owner_lain_tidak_melihat_pesanan_tenant_ini(): void
    {
        $pesanan = $this->pesanQrisLunas();
        [$lain] = $this->bukaToko('lain@contoh.test', 'mejalain');

        $this->app['auth']->forgetGuards();
        $this->actingAs(User::query()->findOrFail($lain->id_pengguna));
        $this->get('/dashboard/pesanan')->assertOk()->assertDontSee($pesanan->kode_pesanan);
        $this->get("/dashboard/pesanan/{$pesanan->id_pesanan}")->assertNotFound();
    }

    // T-15: panel memakai teks Figma dan notifikasi pesanan baru berisi meja, total, dan metode bayar.
    public function test_t15_panel_notifikasi_memakai_teks_figma(): void
    {
        $this->sebagaiOwner();
        $this->get('/dashboard/pesanan')->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Pesanan baru dan status POS akan muncul di sini.');

        $this->pemilik->fresh()->notify(new NewOrderNotification('ODX-0001', 'Meja 07', 86000, 'QRIS'));

        $this->get('/dashboard/pesanan')->assertOk()
            ->assertSee('Pesanan baru dari Meja 07')
            ->assertSee('Rp86.000 · dibayar QRIS')
            ->assertSee('Tandai semua dibaca');

        $this->getJson('/dashboard/notifikasi')->assertOk()
            ->assertJsonPath('belum_dibaca', 1)
            ->assertJsonStructure(['html']);
    }
}
