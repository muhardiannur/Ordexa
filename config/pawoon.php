<?php

// Kredensial Pawoon milik tenant TIDAK di sini; tersimpan terenkripsi di tabel pos_integrations.
return [

    // Pawoon tidak punya sandbox: alamat ini production.
    'base_url' => rtrim((string) env('PAWOON_BASE_URL', 'https://open-api.pawoon.com'), '/'),

    // Detik.
    'timeout' => (int) env('PAWOON_TIMEOUT', 15),

    // Jeda percobaan ulang dalam menit, berurutan. TBD: KT-42.
    'retry_delays' => array_map('intval', explode(',', (string) env('PAWOON_RETRY_DELAYS', '1,5,15'))),

    // Batas waktu total percobaan ulang dalam menit sebelum status Gagal. TBD: KT-42.
    'retry_deadline' => (int) env('PAWOON_RETRY_DEADLINE', 60),

    // Interval polling GET /transactions dalam menit. TBD: KT-44.
    'poll_interval' => (int) env('PAWOON_POLL_INTERVAL', 1),

    // Token diperpanjang bila sisa masa berlakunya tinggal sekian hari. TBD: KT-110.
    'token_refresh_days' => (int) env('PAWOON_TOKEN_REFRESH_DAYS', 30),

    // Foto produk hanya diunduh dari alamat ini beserta subdomainnya.
    'image_hosts' => ['s3-ap-southeast-1.amazonaws.com', 's3.ap-southeast-1.amazonaws.com', 'pawoon.com'],

    // Bawaan true: panggilan asli membuat data sungguhan di akun Pawoon.
    'fake' => (bool) env('PAWOON_FAKE', true),

];
