<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Akun Super Admin awal. Di komputer pengembang: admin@ordexa.test / "password".
 * Di production email dan kata sandi wajib diisi (SEED_ADMIN_EMAIL, SEED_PASSWORD minimal 12 karakter).
 * Akun yang sudah ada tidak diubah.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('ordexa.seed.admin_email');
        $sandi = config('ordexa.seed.password');

        if (! app()->environment(['local', 'testing'])) {
            if (! $email || strlen((string) $sandi) < 12) {
                throw new RuntimeException('Isi SEED_ADMIN_EMAIL dan SEED_PASSWORD (minimal 12 karakter) sebelum seeding di luar komputer pengembang.');
            }
        }

        $email = $email ?: 'admin@ordexa.test';

        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        User::query()->forceCreate([
            'nama' => 'Admin Ordexa',
            'email' => $email,
            'kata_sandi_hash' => $sandi ?: 'password',
            'peran' => UserRole::SuperAdmin,
        ]);
    }
}
