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

    // Interval polling GET /transactions dalam detik untuk tenant yang hanya menunggu konfirmasi kasir. TBD: KT-44.
    'poll_interval_diterima' => (int) env('PAWOON_POLL_INTERVAL_DITERIMA', 5),

    // Interval polling dalam detik untuk tenant yang punya pesanan tunai menunggu bayar. TBD: KT-44.
    'poll_interval_aktif' => (int) env('PAWOON_POLL_INTERVAL_AKTIF', 5),

    // Pesanan lebih tua dari ini (jam) tidak dibaca lagi dari POS, dan jendela polling tidak mundur lebih jauh. KT-106.
    'poll_jendela_jam' => (int) env('PAWOON_POLL_JENDELA_JAM', 24),

    // Nilai online_order_status yang berarti transaksi sudah selesai di POS. Belum terverifikasi, jadi
    // ubah lewat .env bila akun uji menunjukkan nilai lain. TBD: KT-44.
    'status_selesai' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAWOON_STATUS_SELESAI', 'DELIVERED,COLLECTED'))))),

    // Nilai online_order_status bila kasir membatalkan pesanan, misalnya di layar isi nominal. Diverifikasi 12 Des 2026.
    'status_batal' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAWOON_STATUS_BATAL', 'FAILED'))))),

    // Token diperpanjang bila sisa masa berlakunya tinggal sekian hari. TBD: KT-110.
    'token_refresh_days' => (int) env('PAWOON_TOKEN_REFRESH_DAYS', 30),

    // Detik untuk melengkapi opsi dan foto dalam satu permintaan; foto sisanya diteruskan di latar.
    'batas_lengkapi_detik' => (int) env('PAWOON_BATAS_LENGKAPI_DETIK', 20),

    // Foto produk hanya diunduh dari alamat ini beserta subdomainnya.
    'image_hosts' => ['s3-ap-southeast-1.amazonaws.com', 's3.ap-southeast-1.amazonaws.com', 'pawoon.com'],

    // Bawaan true: panggilan asli membuat data sungguhan di akun Pawoon.
    'fake' => (bool) env('PAWOON_FAKE', true),

];
