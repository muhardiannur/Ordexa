<?php

namespace Tests\Unit;

use App\Support\Format;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_rupiah(): void
    {
        $this->assertSame('Rp22.000', Format::rupiah(22000));
        $this->assertSame('Rp1.240.000', Format::rupiah('1240000.00'));
        $this->assertSame('Rp0', Format::rupiah(0));
        $this->assertSame('-Rp5.000', Format::rupiah(-5000));
    }

    public function test_rupiah_ringkas(): void
    {
        $this->assertSame('0', Format::rupiahRingkas(0));
        $this->assertSame('Rp500 rb', Format::rupiahRingkas(500000));
        $this->assertSame('Rp1 jt', Format::rupiahRingkas(1000000));
        $this->assertSame('Rp1,5 jt', Format::rupiahRingkas(1500000));
        $this->assertSame('Rp1,25 jt', Format::rupiahRingkas(1250000));
        $this->assertSame('Rp10 jt', Format::rupiahRingkas(10000000));
    }

    public function test_angka(): void
    {
        $this->assertSame('1.240', Format::angka(1240));
    }

    public function test_jam_dan_tanggal(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);

        $this->assertSame('10.42', Format::jam('2026-11-06 10:42:00'));
        $this->assertSame('6 Nov 2026', Format::tanggal('2026-11-06 10:42:00'));
    }

    public function test_waktu_utc_dikonversi_ke_zona_aplikasi(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);
        $utc = Carbon::parse('2026-11-05 20:00:00', 'UTC');

        $this->assertSame('03.00', Format::jam($utc));
        $this->assertSame('6 Nov 2026', Format::tanggal($utc));
        $this->assertSame('2026-11-05 20:00:00', $utc->format('Y-m-d H:i:s'), 'objek asli tidak berubah');
    }

    public function test_periode(): void
    {
        config(['app.timezone' => 'Asia/Jakarta']);

        $this->assertSame('1 - 30 Nov 2026', Format::periode('2026-11-01', '2026-11-30'));
        $this->assertSame('6 Nov - 5 Des 2026', Format::periode('2026-11-06', '2026-12-05'));
        $this->assertSame('5 Des 2026 - 4 Jan 2027', Format::periode('2026-12-05', '2027-01-04'));
    }

    public function test_hitung_mundur(): void
    {
        $this->assertSame('14:52', Format::hitungMundur(892));
        $this->assertSame('00:00', Format::hitungMundur(-5));
        $this->assertSame('75:00', Format::hitungMundur(4500));
    }

    // Waktu relatif banner B-09: baru saja, menit, jam, hari.
    public function test_selisih_lalu(): void
    {
        Carbon::setTestNow('2026-12-10 17:00:00');

        $this->assertSame('Baru saja', Format::selisihLalu(now()->subSeconds(30)));
        $this->assertSame('5 menit lalu', Format::selisihLalu(now()->subMinutes(5)));
        $this->assertSame('2 jam lalu', Format::selisihLalu(now()->subMinutes(125)));
        $this->assertSame('3 hari lalu', Format::selisihLalu(now()->subDays(3)));
        $this->assertSame('Baru saja', Format::selisihLalu(now()->addMinutes(2)));

        Carbon::setTestNow();
    }

    public function test_nama_bulan_indonesia(): void
    {
        $bulan = array_map(
            fn (int $b) => explode(' ', Format::tanggal(sprintf('2026-%02d-01', $b)))[1],
            range(1, 12),
        );

        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'], $bulan);
    }
}
