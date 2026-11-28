<?php

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_paket' => 'Paket '.fake()->unique()->word(),
            'harga' => 149000,
            'batas_fitur' => ['maks_menu' => 50, 'maks_meja' => 15, 'integrasi_pos' => true, 'laporan_penjualan' => true, 'ekspor' => false],
            'durasi' => 1,
            'status_paket' => PlanStatus::Aktif,
        ];
    }
}
