<?php

// Pengaturan khusus Ordexa yang dibaca seeder.
return [

    'seed' => [
        // Akun Super Admin awal. Di production wajib diisi lewat .env.
        'admin_email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_PASSWORD'),
    ],

    // Banner B-09 di menu Customer: berapa menit tampil sesudah pesanan diterima (dihitung dari waktu bayar). KT-122.
    'banner_diterima_menit' => (int) env('BANNER_DITERIMA_MENIT', 30),

    // Banner B-09 untuk pesanan lunas yang dibatalkan kasir: berapa menit tampil sejak dibatalkan. KT-46.
    'banner_ditolak_menit' => (int) env('BANNER_DITOLAK_MENIT', 15),

    // Batas pesanan bayar di kasir yang belum dibayar, penahan order fiktif. Yang lebih tua dari 'jam' tidak dihitung. KT-124.
    'tunai_belum_dibayar' => [
        'per_perangkat' => (int) env('TUNAI_MAKS_PERANGKAT', 1),
        'per_meja' => (int) env('TUNAI_MAKS_MEJA', 3),
        'jam' => (int) env('TUNAI_BATAS_JAM', 2),
    ],

    // Masa langganan Owner. tanggal_berakhir adalah hari terakhir yang masih tercakup.
    'langganan' => [
        // Lama masa coba gratis, dihitung sejak akun aktif.
        'coba_hari' => (int) env('LANGGANAN_COBA_HARI', 14),
        // Hari masa tenggang sesudah tanggal berakhir. KT-11.
        'tenggang_hari' => (int) env('LANGGANAN_TENGGANG_HARI', 3),
        // Pengingat dikirim ini hari sebelum tanggal berakhir. KT-12.
        'pengingat_hari' => (int) env('LANGGANAN_PENGINGAT_HARI', 7),
    ],

];
