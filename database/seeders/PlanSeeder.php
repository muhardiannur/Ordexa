<?php

namespace Database\Seeders;

use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * Paket awal. TBD: KT-01 harga dan batas mengikuti contoh wireframe.
 * Aman dijalankan ulang: paket yang sudah ada tidak ditimpa.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $paket = [
            ['Starter', 99000, 'Untuk usaha yang baru mencoba pemesanan mandiri.', 20, 8, false, false],
            ['Basic', 149000, 'Untuk kedai kecil yang mulai menerima pesanan lewat QR.', 50, 15, false, true],
            ['Pro', 299000, 'Untuk kafe dan restoran dengan menu dan meja lebih banyak.', null, 40, true, false],
        ];

        foreach ($paket as [$nama, $harga, $deskripsi, $menu, $meja, $ekspor, $populer]) {
            SubscriptionPlan::query()->firstOrCreate(['nama_paket' => $nama], [
                'harga' => $harga,
                'deskripsi' => $deskripsi,
                'batas_fitur' => ['maks_menu' => $menu, 'maks_meja' => $meja, 'integrasi_pos' => true, 'laporan_penjualan' => true, 'ekspor' => $ekspor],
                'durasi' => 1,
                'status_paket' => PlanStatus::Aktif,
                'populer' => $populer,
            ]);
        }
    }
}
