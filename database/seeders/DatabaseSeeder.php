<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Seeder Sprint 1: paket, Super Admin, dan (hanya di komputer pengembang) tenant contoh. */
class DatabaseSeeder extends Seeder
{
    // Event model sengaja tetap aktif: isolasi tenant mengisi id_tenant lewat event.
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            SuperAdminSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
