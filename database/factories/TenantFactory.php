<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $nama = 'Kedai '.fake()->unique()->firstName();

        return [
            'nama_usaha' => $nama,
            'slug' => Str::slug($nama).'-'.fake()->unique()->numberBetween(1, 999999),
            'alamat' => fake()->address(),
            'status' => TenantStatus::Aktif,
        ];
    }
}
