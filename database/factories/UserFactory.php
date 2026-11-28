<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Bawaan: Owner dengan tenant baru. Kata sandi "password" (hanya untuk test). */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi_hash' => 'password',
            'remember_token' => Str::random(10),
            'peran' => UserRole::Owner,
            'id_tenant' => Tenant::factory(),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['peran' => UserRole::SuperAdmin, 'id_tenant' => null]);
    }
}
