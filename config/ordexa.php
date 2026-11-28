<?php

// Pengaturan khusus Ordexa yang dibaca seeder.
return [

    'seed' => [
        // Akun Super Admin awal. Di production wajib diisi lewat .env.
        'admin_email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_PASSWORD'),
    ],

];
