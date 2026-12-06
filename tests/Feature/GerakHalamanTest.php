<?php

namespace Tests\Feature;

use App\Support\GerakHalaman;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Animasi isi halaman hanya diputar saat berpindah menu.
class GerakHalamanTest extends TestCase
{
    // Pasangan alamat asal, alamat tujuan, dan hasil yang diharapkan.
    public static function kasus(): array
    {
        return [
            'dibuka langsung' => [null, '/dashboard/menu', true],
            'dari menu lain' => ['http://localhost/dashboard/meja', '/dashboard/menu', true],
            'dari situs lain' => ['http://contoh.test/dashboard/menu', '/dashboard/menu', true],
            'sesudah simpan atau saring' => ['http://localhost/dashboard/menu?kategori=Kopi', '/dashboard/menu', false],
            'buka drawer' => ['http://localhost/dashboard/menu', '/dashboard/menu/baru', false],
            'tutup drawer' => ['http://localhost/dashboard/menu/baru', '/dashboard/menu', false],
            'ringkasan ke menu' => ['http://localhost/dashboard', '/dashboard/menu', true],
        ];
    }

    #[DataProvider('kasus')]
    public function test_gerak_halaman_mengikuti_asal_kunjungan(?string $asal, string $tujuan, bool $perlu): void
    {
        $request = Request::create('http://localhost'.$tujuan, server: $asal ? ['HTTP_REFERER' => $asal] : []);

        $this->assertSame($perlu, GerakHalaman::perlu($request));
    }
}
