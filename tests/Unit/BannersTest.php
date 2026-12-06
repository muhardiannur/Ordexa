<?php

namespace Tests\Unit;

use App\Support\Banners;
use InvalidArgumentException;
use Tests\TestCase;

class BannersTest extends TestCase
{
    public function test_urutan_dan_maksimal_dua_di_luar_header_setup(): void
    {
        $semua = [
            ['jenis' => 'info', 'message' => 'i'],
            ['jenis' => 'warning', 'message' => 'w'],
            ['jenis' => 'error', 'message' => 'e'],
            ['jenis' => 'setup'],
        ];

        $this->assertSame(['setup', 'error', 'warning'], array_column(Banners::pilih($semua), 'jenis'));
        $this->assertSame(['error', 'warning'], array_column(Banners::pilih(array_slice($semua, 0, 3)), 'jenis'));
    }

    public function test_null_dilewati_dan_urutan_setingkat_dipertahankan(): void
    {
        $hasil = Banners::pilih([null, ['jenis' => 'warning', 'message' => 'a'], null, ['jenis' => 'warning', 'message' => 'b']]);

        $this->assertSame(['a', 'b'], array_column($hasil, 'message'));
        $this->assertSame([], Banners::pilih([]));
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Banners::pilih([['jenis' => 'gagal', 'message' => 'x']]);
    }
}
