<?php

namespace Tests\Feature\Backend;

use App\Models\Tenant;

/** Sprint 4.3 frontend: T-01 Ringkasan memakai teks dan blok dari Figma. */
class DashboardPageTest extends PosSyncTestCase
{
    private function sebagaiOwner(): void
    {
        // T-01 hanya tampil setelah setup tuntas; sebelumnya /dashboard menampilkan P-06.
        Tenant::query()->whereKey($this->pemilik->id_tenant)->update(['setup_selesai_pada' => now()]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->pemilik->fresh());
    }

    // Belum ada pesanan: KPI nol dan empty state tiap blok.
    public function test_t01_belum_ada_pesanan(): void
    {
        $this->sebagaiOwner();

        $this->get('/dashboard')->assertOk()
            ->assertSee('Ringkasan')
            ->assertSee('Perlu tindakan')
            ->assertSee('Pendapatan hari ini')
            ->assertSee('Rp0')
            ->assertSee('Belum ada transaksi')
            ->assertSee('Belum ada pesanan hari ini')
            ->assertSee('Pesanan dari QR meja akan muncul di sini secara langsung.')
            ->assertSee('Belum ada penjualan')
            ->assertSee('Menu terlaris muncul setelah ada pesanan.')
            ->assertSee('Belum ada pendapatan hari ini')
            ->assertSee('Status sistem')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }

    // Ada pesanan: KPI terisi, pesanan terbaru tampil, status POS Gagal masuk Perlu tindakan.
    public function test_t01_ada_pesanan_dan_gagal(): void
    {
        $this->pawoonGagal(400);
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard')->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Lihat semua pesanan')
            // Baris Pesanan terbaru memakai badge status pesanan, bukan status kirim ke POS.
            ->assertSee('Pesanan Diterima')
            ->assertDontSee('Terkirim ke POS</span>', false)
            ->assertSee('1 pesanan gagal terkirim ke POS. Kirim ulang atau input manual di kasir agar tidak terlewat dapur.')
            ->assertSee('Lihat pesanan')
            ->assertSee('1 hal perlu diperiksa')
            ->assertSee('Hanya pesanan lunas');
    }

    // Filter periode di kanan atas: pilihan mengubah judul KPI dan menu terlaris; nilai tak dikenal jatuh ke "Hari ini".
    public function test_t01_filter_periode(): void
    {
        $this->sebagaiOwner();

        $this->get('/dashboard')->assertOk()->assertSee('Hari ini')->assertSee('30 hari terakhir');
        $this->get('/dashboard?periode=7hari')->assertOk()
            ->assertSee('Pendapatan 7 hari terakhir')->assertSee('Menu terlaris 7 hari terakhir');
        $this->get('/dashboard?periode=kemarin')->assertOk()->assertSee('Pesanan kemarin');
        $this->get('/dashboard?periode=ngawur')->assertOk()->assertSee('Pendapatan hari ini');
    }

    // Grafik 7 hari punya keterangan sumbu dan tooltip rincian.
    public function test_t01_grafik_punya_keterangan_dan_tooltip(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard')->assertOk()
            ->assertSee('group-hover:flex', false)
            ->assertSee('group-hover:flex', false);
    }

    // Pesanan terbaru mengikuti periode: pesanan hari ini tidak muncul saat periode Kemarin.
    public function test_t01_pesanan_terbaru_mengikuti_periode(): void
    {
        $pesanan = $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $this->get('/dashboard?periode=7hari')->assertOk()->assertSee($pesanan->kode_pesanan);
        $this->get('/dashboard?periode=kemarin')->assertOk()
            ->assertDontSee($pesanan->kode_pesanan)->assertSee('Belum ada pesanan kemarin');
    }

    // Grafik pendapatan mengikuti periode: per jam untuk Hari ini dan Kemarin, per hari untuk 7 dan 30 hari terakhir.
    public function test_t01_grafik_mengikuti_periode(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $hari = $this->get('/dashboard')->assertOk()->assertSee('Pendapatan per jam hari ini');
        // Minimal jam 08-20 (13 batang); lebih bila ada penjualan di luar jam itu (pesanan uji dibuat saat ini).
        $this->assertGreaterThanOrEqual(13, count($hari->viewData('grafik')['items']));
        $this->assertCount(1, array_filter(array_column($hari->viewData('grafik')['items'], 'current')));
        $this->assertSame(2, $hari->viewData('grafik')['tiap']);

        $kemarin = $this->get('/dashboard?periode=kemarin')->assertOk()->assertSee('Pendapatan per jam kemarin')->assertSee('Belum ada pendapatan kemarin');
        $this->assertNotContains(true, array_column($kemarin->viewData('grafik')['items'], 'current'));

        $tujuh = $this->get('/dashboard?periode=7hari')->assertOk()->assertSee('Pendapatan 7 hari terakhir');
        $this->assertCount(7, $tujuh->viewData('grafik')['items']);
        $this->assertTrue(collect($tujuh->viewData('grafik')['items'])->last()['current']);

        $tigaPuluh = $this->get('/dashboard?periode=30hari')->assertOk()->assertSee('Pendapatan 30 hari terakhir');
        $this->assertCount(30, $tigaPuluh->viewData('grafik')['items']);
        $this->assertSame(5, $tigaPuluh->viewData('grafik')['tiap']);
    }

    // Penyebut "Terkirim hari ini" di Status sistem tidak ikut filter periode.
    public function test_t01_terkirim_hari_ini_tidak_ikut_periode(): void
    {
        $this->pesanQrisLunas();
        $this->sebagaiOwner();

        $d = $this->get('/dashboard?periode=kemarin')->assertOk();
        $this->assertSame(1, $d->viewData('statusSistem')['pos']['pesanan_hari_ini']);
    }
}
