<?php

/*
 * Halaman dengan DATA CONTOH, hanya untuk test tampilan (dimuat PageTest). Bukan rute aplikasi:
 * dipakai supaya semua state, termasuk yang sulit dibuat lewat alur asli, tetap teruji.
 */

use Illuminate\Mail\Markdown;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

Route::prefix('pratinjau')->group(function () {
    $states = [
        'landing' => ['isi', 'tanpa-paket'],
        'masuk' => ['kosong', 'terisi', 'salah', 'dibatasi', 'tidak-aktif'],
        'lupa-sandi' => ['kosong', 'terisi', 'terkirim'],
        'reset-sandi' => ['kosong', 'galat', 'berhasil', 'tidak-valid'],
        'daftar' => ['kosong', 'terisi', 'galat'],
        'daftar-paket' => ['belum', 'terpilih', 'qris', 'qris-dibayar', 'qris-gagal', 'kedaluwarsa', 'berhasil', 'tanpa-paket'],
        'langganan' => ['aktif', 'tenggang', 'berakhir', 'pro', 'kosong', 'banyak', 'ubah-galat', 'qris', 'qris-gagal', 'diperpanjang', 'ganti-paket'],
        'email' => ['aktivasi', 'reset-sandi', 'aktivasi-teks', 'reset-sandi-teks'],
    ];

    Route::get('/', fn () => response()->json($states));

    // Jawaban cek status pembayaran untuk modal QRIS.
    Route::get('/status/{status}', fn (string $status) => response()->json(['status' => $status]));

    Route::get('/bukti', fn () => response("Bukti contoh\n", 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="bukti-contoh.pdf"',
    ]));

    Route::get('/{halaman}/{state}', function (string $halaman, string $state) use ($states) {
        abort_unless(in_array($state, $states[$halaman] ?? [], true), 404);

        $errors = function (array $pesan): void {
            View::share('errors', (new ViewErrorBag)->put('default', new MessageBag($pesan)));
        };
        $isian = fn (array $nilai) => session()->now('_old_input', $nilai);

        $plans = [
            [
                'id_paket' => 1, 'nama_paket' => 'Starter', 'harga' => 99000, 'populer' => false,
                'deskripsi' => 'Untuk usaha yang baru mencoba pemesanan mandiri.',
                'ringkasan' => '20 menu · 8 meja · integrasi POS',
                'fitur' => [['label' => '20 menu', 'tersedia' => true], ['label' => '8 meja', 'tersedia' => true], ['label' => 'Integrasi POS Pawoon', 'tersedia' => true], ['label' => 'Laporan penjualan', 'tersedia' => true], ['label' => 'Ekspor CSV/Excel', 'tersedia' => false]],
            ],
            [
                'id_paket' => 2, 'nama_paket' => 'Basic', 'harga' => 149000, 'populer' => true,
                'deskripsi' => 'Untuk kedai kecil yang mulai menerima pesanan lewat QR.',
                'ringkasan' => '50 menu · 15 meja · integrasi POS',
                'fitur' => [['label' => '50 menu', 'tersedia' => true], ['label' => '15 meja', 'tersedia' => true], ['label' => 'Integrasi POS Pawoon', 'tersedia' => true], ['label' => 'Laporan penjualan', 'tersedia' => true], ['label' => 'Ekspor CSV/Excel', 'tersedia' => false]],
            ],
            [
                'id_paket' => 3, 'nama_paket' => 'Pro', 'harga' => 299000, 'populer' => false,
                'deskripsi' => 'Untuk kafe dan restoran dengan menu dan meja lebih banyak.',
                'ringkasan' => 'Menu tanpa batas · 40 meja · ekspor laporan',
                'fitur' => [['label' => 'Menu tanpa batas', 'tersedia' => true], ['label' => '40 meja', 'tersedia' => true], ['label' => 'Integrasi POS Pawoon', 'tersedia' => true], ['label' => 'Laporan penjualan', 'tersedia' => true], ['label' => 'Ekspor CSV/Excel', 'tersedia' => true]],
            ],
        ];

        // Pola contoh, BUKAN kode QR yang bisa dipindai.
        $kotak = '';
        foreach (range(0, 20) as $y) {
            foreach (range(0, 20) as $x) {
                if (($x * 7 + $y * 3 + $x * $y) % 5 < 2) {
                    $kotak .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }
        $qr = new HtmlString('<svg viewBox="0 0 21 21" fill="currentColor" aria-hidden="true">'.$kotak.'</svg>');

        $bayar = fn (string $status, array $tambahan = []) => [
            'id_paket' => 2, 'nama_paket' => 'Basic', 'nama_usaha' => 'Kedai Rimbun', 'judul' => 'Perpanjang Basic', 'aksi' => 'perpanjang',
            'total' => 149000, 'referensi' => 'LGN-0012-1', 'sisa_detik' => 892, 'status' => $status, 'qr_svg' => $qr,
            'status_url' => url('/pratinjau/status/'.($tambahan['jawab'] ?? 'menunggu')),
        ] + $tambahan;

        switch ($halaman) {
            case 'email':
                [$view, $data] = str_starts_with($state, 'aktivasi')
                    ? ['emails.activation', ['ownerName' => 'Dimas Prasetyo', 'businessName' => 'Kedai Rimbun', 'email' => 'dimas@kedairimbun.id', 'url' => url('/dashboard')]]
                    : ['emails.password-reset', ['url' => url('/reset-sandi/'.str_repeat('a1b2c3d4', 8)).'?email=dimas%40kedairimbun.id', 'expiresInMinutes' => 60]];
                $markdown = app(Markdown::class);

                return str_ends_with($state, '-teks')
                    ? response((string) $markdown->renderText($view, $data), 200, ['Content-Type' => 'text/plain; charset=UTF-8'])
                    : response((string) $markdown->render($view, $data));

            case 'landing':
                return view('owner.landing', ['plans' => $state === 'isi' ? $plans : []]);

            case 'masuk':
                if ($state !== 'kosong') {
                    $isian(['email' => 'dimas@kedairimbun.id']);
                }
                if ($pesan = ['salah' => __('auth.failed', [], 'id'), 'dibatasi' => __('auth.throttle', ['seconds' => 45], 'id'), 'tidak-aktif' => __('auth.tenant_inactive', [], 'id')][$state] ?? null) {
                    $errors(['auth' => $pesan]);
                }

                return view('auth.login');

            case 'lupa-sandi':
                if ($state === 'terisi') {
                    $isian(['email' => 'dimas@kedairimbun.id']);
                }
                if ($state === 'terkirim') {
                    session()->now('reset_email', 'dimas@kedairimbun.id');
                }

                return view('auth.forgot-password');

            case 'reset-sandi':
                if ($state === 'berhasil') {
                    session()->now('reset_done', true);
                }
                if ($state === 'galat') {
                    // Contoh galat backend.
                    $errors(['password' => 'Ulangi kata sandi belum sama.']);
                }

                return view('auth.reset-password', ['token' => 'contoh', 'email' => 'dimas@kedairimbun.id', 'tokenValid' => $state !== 'tidak-valid']);

            case 'daftar':
                if ($state !== 'kosong') {
                    $isian(['nama_usaha' => 'Kedai Rimbun', 'nama' => 'Dimas Prasetyo', 'email' => 'dimas@kedairimbun.id', 'setuju' => $state === 'terisi' ? '1' : null]);
                }
                if ($state === 'galat') {
                    $errors([
                        'email' => 'Email ini sudah terdaftar. Masuk atau pakai email lain.',
                        'password' => 'Kata sandi minimal 8 karakter.',
                        'setuju' => 'Centang persetujuan untuk melanjutkan.',
                    ]);
                }

                return view('owner.register.account');

            case 'daftar-paket':
                return view('owner.register.plan', [
                    'plans' => $state === 'tanpa-paket' ? [] : $plans,
                    'selected' => $state === 'belum' ? null : 2,
                    'payment' => match ($state) {
                        'qris' => $bayar('menunggu'),
                        'qris-dibayar' => $bayar('menunggu', ['jawab' => 'dibayar']),
                        'qris-gagal' => $bayar('menunggu', ['jawab' => 'gagal']),
                        'kedaluwarsa' => $bayar('kedaluwarsa', ['jawab' => 'kedaluwarsa']),
                        default => null,
                    },
                    'success' => $state === 'berhasil' ? ['nama_usaha' => 'Kedai Rimbun', 'email' => 'dimas@kedairimbun.id'] : null,
                ]);

            case 'langganan':
                $pro = in_array($state, ['pro', 'ganti-paket'], true);
                $panjang = $state === 'diperpanjang';
                $baris = fn (string $bayarPada, string $mulai, string $selesai, string $paket = 'Basic', int $nominal = 149000) => [
                    'tanggal_bayar' => $bayarPada, 'periode_mulai' => $mulai, 'periode_selesai' => $selesai, 'nama_paket' => $paket,
                    'nominal' => $nominal, 'metode' => 'QRIS', 'status_label' => 'Lunas', 'status_color' => 'success', 'unduh_url' => url('/pratinjau/bukti'),
                ];
                $tagihan = [
                    $baris('2026-10-31', '2026-11-01', '2026-11-30'),
                    $baris('2026-09-30', '2026-10-01', '2026-10-31'),
                    $baris('2026-09-01', '2026-09-01', '2026-09-30'),
                ];
                if ($panjang) {
                    array_unshift($tagihan, $baris('2026-11-06', '2026-12-01', '2026-12-31'));
                }
                if ($pro) {
                    array_unshift($tagihan, $baris('2026-11-06', '2026-11-06', '2026-12-05', 'Pro', 299000));
                }
                if ($state === 'kosong') {
                    $tagihan = [];
                }
                $total = $state === 'banyak' ? 12 : count($tagihan);
                if ($state === 'banyak') {
                    while (count($tagihan) < 7) {
                        $tagihan = array_merge($tagihan, array_slice($tagihan, 0, 7 - count($tagihan)));
                    }
                }
                if ($state === 'ubah-galat') {
                    $errors(['id_paket' => 'Pilih paket yang berbeda dari paket saat ini.']);
                }

                $status = ['tenggang' => 'masa_tenggang', 'berakhir' => 'berakhir'][$state] ?? 'aktif';

                return view('owner.subscription', [
                    'userName' => 'Dimas Prasetyo',
                    'infoName' => 'Kedai Rimbun',
                    'infoDescription' => 'Paket '.($pro ? 'Pro' : 'Basic').' · '.['masa_tenggang' => 'tenggang', 'berakhir' => 'berakhir', 'aktif' => 'aktif'][$status],
                    'businessName' => 'Kedai Rimbun',
                    'subscription' => [
                        'status' => $status,
                        'nama_paket' => $pro ? 'Pro' : 'Basic',
                        'harga' => $pro ? 299000 : 149000,
                        'tanggal_berakhir' => $pro ? '2026-12-05' : ($panjang ? '2026-12-31' : '2026-11-30'),
                        'sisa_hari' => $pro ? 29 : ($panjang ? 55 : 24),
                        'akhir_tenggang' => '2026-12-03',
                    ],
                    'usage' => [
                        ['label' => 'Menu aktif', 'used' => 12, 'max' => $pro ? null : 50, 'unit' => 'menu'],
                        ['label' => 'Meja aktif', 'used' => 12, 'max' => $pro ? 40 : 15, 'unit' => 'meja'],
                    ],
                    'usageNote' => $pro ? 'Semua batas paket Pro berlaku sampai 5 Des 2026.' : 'Kuota meja hampir penuh. Paket Pro mendukung hingga 40 meja.',
                    'invoices' => new LengthAwarePaginator($tagihan, $total, 7, 1, ['path' => url()->current()]),
                    'plans' => [
                        ['alasan_nonaktif' => 'Tidak bisa dipilih: ada 12 meja aktif, Starter maks. 8 meja.', 'saat_ini' => false] + $plans[0],
                        ['saat_ini' => ! $pro, 'ringkasan' => '50 menu · 15 meja · integrasi POS Pawoon'] + $plans[1],
                        ['saat_ini' => $pro, 'ringkasan' => 'Menu tanpa batas · 40 meja · integrasi POS Pawoon'] + $plans[2],
                    ],
                    'payment' => match ($state) {
                        'qris' => $bayar('menunggu'),
                        'qris-gagal' => $bayar('gagal', ['jawab' => 'gagal']),
                        default => null,
                    },
                    'success' => match ($state) {
                        'diperpanjang' => ['judul' => 'Langganan diperpanjang', 'keterangan' => 'Paket Basic aktif sampai 31 Des 2026.', 'nama_paket' => 'Basic', 'periode_mulai' => '2026-12-01', 'periode_selesai' => '2026-12-31', 'nominal' => 149000, 'dibayar_pada' => '2026-11-06 11:42:00'],
                        'ganti-paket' => ['judul' => 'Paket Pro sudah aktif', 'keterangan' => 'Batas meja naik menjadi 40 dan menu tanpa batas.', 'nama_paket' => 'Pro', 'periode_mulai' => '2026-11-06', 'periode_selesai' => '2026-12-05', 'nominal' => 299000, 'dibayar_pada' => '2026-11-06 11:48:00'],
                        default => null,
                    },
                ]);
        }
    });
});
