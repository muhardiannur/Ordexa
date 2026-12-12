<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PosSyncStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Report\SalesReport;
use App\Services\Report\SalesReportExporter;
use Illuminate\Support\Carbon;

/** Sprint 4.4: laporan T-09, ekspor, gerbang fitur paket, dan data dashboard T-01. */
class ReportTest extends CustomerTestCase
{
    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Tengah hari supaya pesanan "hari ini" tidak melewati batas tanggal.
        Carbon::setTestNow('2026-12-10 12:00:00');

        // Paket uji memakai batas lengkap; tes gerbang fitur mengubahnya sendiri. Setup dianggap tuntas supaya /dashboard menampilkan T-01.
        $this->fitur(['maks_menu' => 100, 'maks_meja' => 20, 'integrasi_pos' => true, 'laporan_penjualan' => true, 'ekspor' => true]);
        Tenant::query()->whereKey($this->toko->id_tenant)->update(['setup_selesai_pada' => now()]);
    }

    private function sebagaiOwner(?User $owner = null): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs(($owner ?? $this->pemilik)->fresh());
    }

    // Satu pesanan dengan satu menu; metode menentukan baris pembayaran.
    private function buat(OrderStatus $status, string $waktu, PaymentMethod $metode = PaymentMethod::Qris, int $jumlah = 1, string $menu = 'Kopi Susu', int $harga = 20000, ?PosSyncStatus $pos = PosSyncStatus::Berhasil): Order
    {
        $kode = sprintf('ODX-%04d', ++$this->nomor);

        return $this->sebagai($this->pemilik, function () use ($status, $waktu, $metode, $jumlah, $menu, $harga, $pos, $kode): Order {
            $p = Order::query()->create([
                'nomor_meja' => 'Meja 01', 'kode_pesanan' => $kode, 'status_pesanan' => $status, 'status_sinkron_pos' => $pos,
                'email_customer' => 'tamu@contoh.test', 'total_harga' => $jumlah * $harga, 'waktu_dibuat' => $waktu,
            ]);
            $p->item()->create(['id_menu' => $menu === 'Kopi Susu' ? $this->kopi->id_menu : null, 'nama_menu' => $menu, 'jumlah' => $jumlah, 'harga_satuan' => $harga]);
            Payment::query()->create([
                'id_pesanan_atau_langganan' => $p->id_pesanan, 'jenis_pembayaran' => PaymentType::Pesanan, 'metode' => $metode,
                'status_pembayaran' => $status === OrderStatus::MenungguPembayaranTunai ? PaymentStatus::Menunggu : PaymentStatus::Dibayar,
                'jumlah' => $jumlah * $harga, 'waktu_bayar' => now(),
            ]);

            return $p;
        });
    }

    // Data contoh: dua lunas hari ini (QRIS dan tunai), satu kemarin, satu belum dibayar, satu dibatalkan.
    private function isi(): void
    {
        $this->buat(OrderStatus::PesananDiterima, '2026-12-10 09:00:00', PaymentMethod::Qris, 2);
        $this->buat(OrderStatus::Selesai, '2026-12-10 10:00:00', PaymentMethod::Tunai, 1, 'Roti Bakar', 15000);
        $this->buat(OrderStatus::PesananDiterima, '2026-12-09 10:00:00', PaymentMethod::Qris, 1);
        $this->buat(OrderStatus::MenungguPembayaranTunai, '2026-12-10 11:00:00', PaymentMethod::Tunai);
        $this->buat(OrderStatus::Dibatalkan, '2026-12-10 11:30:00');
    }

    private function laporan(array $query = []): array
    {
        return $this->get('/dashboard/laporan?'.http_build_query($query))->assertOk()->viewData('ringkasan');
    }

    public function test_harian_hanya_menghitung_pesanan_lunas(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->laporan(['periode' => 'harian', 'tanggal' => '2026-12-10']);

        $this->assertSame(2, $r['pesanan']);
        $this->assertSame(55000, $r['pendapatan']);
        $this->assertSame(27500, $r['rata_rata']);
        $this->assertSame(3, $r['item_terjual']);
        $this->assertSame(1, $r['qris']);
        $this->assertSame(1, $r['tunai']);
    }

    public function test_mingguan_dan_bulanan_mencakup_rentangnya(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        // 10 Des 2026 hari Kamis; minggunya Senin 7 sampai Minggu 13.
        $this->assertSame(3, $this->laporan(['periode' => 'mingguan', 'tanggal' => '2026-12-10'])['pesanan']);
        $this->assertSame(3, $this->laporan(['periode' => 'bulanan', 'tanggal' => '2026-12-10'])['pesanan']);
        $this->assertSame(0, $this->laporan(['periode' => 'bulanan', 'tanggal' => '2026-11-15'])['pesanan']);
    }

    public function test_menu_terlaris_dan_kategori(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->laporan(['periode' => 'harian', 'tanggal' => '2026-12-10']);

        $this->assertSame(['nama' => 'Kopi Susu', 'jumlah' => 2, 'pendapatan' => 40000], $r['menu_terlaris'][0]);
        $this->assertSame('Roti Bakar', $r['menu_terlaris'][1]['nama']);
        // Menu yang tidak punya id menu masuk Lainnya.
        $this->assertContains('Lainnya', array_column($r['kategori'], 'nama'));
    }

    // Porsi kategori dibulatkan dengan metode sisa terbesar, jadi totalnya selalu 100.
    public function test_porsi_kategori_berjumlah_100(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->laporan(['periode' => 'harian', 'tanggal' => '2026-12-10']);

        $this->assertSame(100, array_sum(array_column($r['kategori'], 'persen')));
    }

    // Kategori tidak dipotong di layanan; halaman menampilkan 5 teratas dan tombol "Lihat semua".
    public function test_kategori_lebih_dari_lima_tampil_dengan_lihat_semua(): void
    {
        $this->isi();
        $this->sebagaiOwner();
        $item = OrderItem::withoutGlobalScopes()->first();

        foreach (range(1, 6) as $n) {
            $menu = new Menu(['nama_menu' => "Menu $n", 'kategori' => "Kat $n", 'harga' => 1000, 'status_menu' => 'Aktif']);
            $menu->id_tenant = $this->pemilik->id_tenant;
            $menu->save();
            $salin = $item->replicate();
            $salin->id_menu = $menu->id_menu;
            $salin->save();
        }

        $this->get('/dashboard/laporan?periode=harian&tanggal=2026-12-10')
            ->assertOk()
            ->assertSee('Lihat semua')
            ->assertSee('Semua kategori');
    }

    public function test_grafik_memuat_semua_hari_dalam_periode(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->laporan(['periode' => 'mingguan', 'tanggal' => '2026-12-10']);

        $this->assertCount(7, $r['per_hari']);
        $this->assertSame(55000, $r['per_hari']['2026-12-10']);
        $this->assertSame(0, $r['per_hari']['2026-12-08']);
    }

    public function test_pilihan_tidak_valid_jatuh_ke_bawaan(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->get('/dashboard/laporan?periode=tahunan&tanggal=bukan-tanggal')->assertOk();

        $this->assertSame('bulanan', $r->viewData('periode'));
        $this->assertSame('2026-12-10', $r->viewData('tanggal'));
    }

    public function test_laporan_tidak_mencampur_data_tenant_lain(): void
    {
        $this->isi();
        [$lain] = $this->bukaToko('lain@contoh.test', 'mejalain');
        $this->sebagaiOwner($lain);

        $this->assertSame(0, $this->laporan(['periode' => 'harian', 'tanggal' => '2026-12-10'])['pesanan']);
    }

    public function test_ekspor_csv_berisi_pesanan_lunas_periode_itu(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $r = $this->get('/dashboard/laporan/ekspor?periode=harian&tanggal=2026-12-10&format=csv')->assertOk();
        $isi = $r->streamedContent();

        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('Kode Pesanan', $isi);
        $this->assertSame(3, substr_count($isi, "\n"));
        $this->assertStringContainsString('ODX-0001', $isi);
        $this->assertStringNotContainsString('ODX-0003', $isi);
        $this->assertStringNotContainsString('ODX-0004', $isi);
    }

    public function test_ekspor_excel_adalah_berkas_xlsx_yang_valid(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $isi = $this->get('/dashboard/laporan/ekspor?periode=harian&tanggal=2026-12-10&format=xlsx')->assertOk()->streamedContent();
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $isi);
        $zip = new \ZipArchive;

        $this->assertTrue($zip->open($berkas));
        // Laporan T-09: lembar 1 Ringkasan, 2 Pesanan, 3 Per kategori, plus chart.
        $nama = $zip->getFromName('xl/workbook.xml');
        $ringkasan = $zip->getFromName('xl/worksheets/sheet1.xml');
        $lembar = $zip->getFromName('xl/worksheets/sheet2.xml');
        $kategori = $zip->getFromName('xl/worksheets/sheet3.xml');
        $chart = $zip->getFromName('xl/charts/chart1.xml');
        $gaya = $zip->getFromName('xl/styles.xml');
        $zip->close();
        @unlink($berkas);

        foreach ([$nama, $ringkasan, $lembar, $kategori, $chart, $gaya] as $xml) {
            $this->assertNotFalse(simplexml_load_string($xml));
        }

        $this->assertStringContainsString('Ringkasan', $nama);
        $this->assertStringContainsString('Per kategori', $nama);
        $this->assertStringContainsString('Laporan Penjualan', $ringkasan);
        $this->assertStringContainsString('Pendapatan per jam', $chart);
        $this->assertStringContainsString('ODX-0001', $lembar);
        $this->assertStringContainsString('<v>40000</v>', $lembar);
        $this->assertStringContainsString('<f>SUM(H2:H', $lembar);
        // Porsi kategori tersimpan sebagai angka (bukan teks) agar tampil sebagai persen.
        $this->assertMatchesRegularExpression('/<c r="D2" s="8"><v>[0-9.]+<\/v><\/c>/', $kategori);
    }

    public function test_ekspor_menetralkan_sel_yang_seperti_rumus(): void
    {
        $this->assertSame("'=SUM(A1)", SalesReportExporter::aman('=SUM(A1)'));
        $this->assertSame('-', SalesReportExporter::aman('-'));
        $this->assertSame(500, SalesReportExporter::aman(500));
    }

    // Paket tenant diganti batas fiturnya, seperti Super Admin mengubah paket.
    private function fitur(array $batas): void
    {
        SubscriptionPlan::query()->whereKey($this->toko->id_paket)->update(['batas_fitur' => json_encode($batas)]);
    }

    public function test_tanpa_fitur_laporan_rute_dan_menu_tidak_ada(): void
    {
        $this->fitur(['maks_menu' => 10, 'maks_meja' => 5, 'integrasi_pos' => true]);
        $this->sebagaiOwner();

        $this->get('/dashboard/laporan')->assertNotFound();
        $this->get('/dashboard/laporan/ekspor')->assertNotFound();
        // Menu Laporan hilang dari sidebar.
        $this->get('/dashboard/pesanan')->assertOk()->assertDontSee('/dashboard/laporan');
    }

    public function test_tanpa_fitur_ekspor_hanya_ekspor_yang_404(): void
    {
        $this->fitur(['maks_menu' => 10, 'maks_meja' => 5, 'integrasi_pos' => true, 'laporan_penjualan' => true]);
        $this->sebagaiOwner();

        $this->get('/dashboard/laporan')->assertOk();
        $this->assertFalse($this->get('/dashboard/laporan')->viewData('bisaEkspor'));
        $this->get('/dashboard/laporan/ekspor')->assertNotFound();
    }

    public function test_dashboard_menghitung_kpi_hari_ini_dan_perbandingan_kemarin(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $d = $this->get('/dashboard')->assertOk();

        $kpi = $d->viewData('kpi');
        $this->assertSame(55000, $kpi['pendapatan']);
        $this->assertSame(175, $kpi['banding_kemarin']);
        $this->assertSame(2, $kpi['pesanan']);
        $this->assertSame(2, $kpi['terkirim']);
        // Pesanan terbaru mengikuti periode (hari ini), jadi pesanan kemarin tidak ikut.
        $this->assertCount(2, $d->viewData('pesananTerbaru'));
        // Grafik hari ini per jam (08-20 = 13 batang), jam berjalan disorot.
        $this->assertCount(13, $d->viewData('grafik')['items']);
    }

    public function test_dashboard_perlu_tindakan_urut_prioritas_dan_maksimal_tiga(): void
    {
        // Gagal terkirim, POS belum terhubung, dan menu tanpa produk: POS belum terhubung sehingga yang ketiga tidak dihitung.
        $this->buat(OrderStatus::PesananDiterima, '2026-12-10 09:00:00', pos: PosSyncStatus::Gagal);
        $this->sebagaiOwner();

        $tindakan = $this->get('/dashboard')->assertOk()->viewData('perluTindakan');

        $this->assertLessThanOrEqual(3, count($tindakan));
        $this->assertSame('pesanan_gagal', $tindakan[0]['kunci']);
        $this->assertSame(1, $tindakan[0]['jumlah']);
    }

    public function test_dashboard_tanpa_pesanan_tidak_error(): void
    {
        $this->sebagaiOwner();

        $d = $this->get('/dashboard')->assertOk();

        $this->assertSame(0, $d->viewData('kpi')['pesanan']);
        $this->assertNull($d->viewData('kpi')['banding_kemarin']);
        $this->assertSame([], $d->viewData('menuTerlaris'));
    }

    public function test_rentang_minggu_dimulai_senin(): void
    {
        [$dari, $sampai] = SalesReport::rentang('mingguan', Carbon::parse('2026-12-13'));

        $this->assertSame('2026-12-07', $dari->toDateString());
        $this->assertSame('2026-12-13', $sampai->toDateString());
    }

    // Sprint 4.3 frontend: T-09 memakai teks Figma.
    public function test_t09_harian_memakai_teks_figma(): void
    {
        $this->isi();
        $this->sebagaiOwner();

        $this->get('/dashboard/laporan?periode=harian&tanggal=2026-12-10')->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Ringkasan penjualan dari pesanan yang masuk lewat Ordexa.')
            ->assertSee('Harian')->assertSee('Mingguan')->assertSee('Bulanan')
            ->assertSee('Pendapatan per jam')
            ->assertSee('Rata-rata per pesanan')
            ->assertSee('QRIS (1) · tunai (1)')
            ->assertSee('175%')->assertSee('dari kemarin')
            ->assertSee('Menu terlaris')
            ->assertSee('Hari ini')
            ->assertSee('Penjualan per kategori')
            ->assertSee('Unduh CSV')
            ->assertSee('Unduh Excel (.xlsx)')
            ->assertDontSee('Halaman ini sedang disiapkan');
    }

    public function test_t09_kosong_dan_tanpa_fitur_ekspor(): void
    {
        $this->fitur(['maks_menu' => 100, 'maks_meja' => 20, 'integrasi_pos' => true, 'laporan_penjualan' => true, 'ekspor' => false]);
        $this->sebagaiOwner();

        $this->get('/dashboard/laporan?periode=bulanan&tanggal=2026-12')->assertOk()
            ->assertSee('Pendapatan per hari')
            ->assertSee('Desember 2026')
            ->assertSee('Belum ada transaksi')
            ->assertSee('Belum ada pendapatan pada periode ini')
            ->assertSee('Belum ada penjualan')
            ->assertSee('Belum ada data penjualan')
            ->assertDontSee('Unduh CSV');
    }

    // Pemilih Mingguan memakai input minggu; isian YYYY-Www dibaca sebagai minggu itu (Senin sampai Minggu).
    public function test_t09_pemilih_mingguan_memakai_input_minggu(): void
    {
        $this->sebagaiOwner();

        $this->get('/dashboard/laporan?periode=mingguan&tanggal=2026-W50')->assertOk()
            ->assertSee('type="week"', false)->assertSee('value="2026-W50"', false);
        $this->get('/dashboard/laporan?periode=harian')->assertOk()->assertSee('type="date"', false);
    }
}
