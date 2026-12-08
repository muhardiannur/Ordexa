<?php

// Kredensial platform: hanya dari .env, dibaca lewat config(). Jangan menulis nilainya di sini.
return [

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    // false = sandbox (api.sandbox.midtrans.com).
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    // Batas waktu bayar QRIS dalam menit. TBD: KT-31, usulan 10.
    'qris_expiry' => (int) env('MIDTRANS_QRIS_EXPIRY', 10),

    // Menit sesudah QRIS pesanan habis sebelum pesanan yang dibiarkan dibatalkan otomatis. TBD: KT-31.
    'batas_tindakan' => (int) env('MIDTRANS_BATAS_TINDAKAN', 10),

    // true = pakai respons tiruan tests/Fixtures/midtrans/, tanpa memanggil Midtrans.
    'fake' => (bool) env('MIDTRANS_FAKE', false),

];
