<?php

namespace App\Services\Midtrans;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Respons tiruan Midtrans dari tests/Fixtures/midtrans/, untuk MIDTRANS_FAKE=true dan test.
 * Status transaksi tiruan disimpan di cache dan diubah lewat "php artisan ordexa:midtrans".
 * Tidak pernah dipakai di production (dicegah di MidtransClient).
 */
final class MidtransFake
{
    /** transaction_status => status_code balasan Midtrans. */
    public const STATUS = [
        'pending' => '201',
        'settlement' => '200',
        'capture' => '200',
        'expire' => '407',
        'deny' => '202',
        'cancel' => '200',
        'failure' => '202',
    ];

    // Pasang balasan palsu untuk panggilan charge dan cek status.
    public static function install(): void
    {
        Http::fake([
            // Tiruan pembuatan QR.
            '*midtrans.com/v2/charge' => function (Request $request) {
                $data = $request->data();
                $orderId = $data['transaction_details']['order_id'];
                $jumlah = (int) $data['transaction_details']['gross_amount'];

                // Midtrans menolak order ID yang sudah pernah dipakai.
                if (Cache::has(self::key($orderId))) {
                    return Http::response(['status_code' => '406', 'status_message' => 'The request could not be completed due to a conflict with the current state of the target resource']);
                }
                self::set($orderId, 'pending', $jumlah);

                return Http::response(self::fixture('charge', $orderId, $jumlah));
            },

            // Tiruan cek status transaksi.
            '*midtrans.com/v2/*/status' => function (Request $request) {
                $orderId = rawurldecode(explode('/', parse_url($request->url(), PHP_URL_PATH))[2]);
                $data = Cache::get(self::key($orderId));

                if ($data === null) {
                    return Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]);
                }

                return Http::response(self::fixture('status', $orderId, $data['jumlah'], $data['status']));
            },
        ]);
    }

    // Ubah status transaksi tiruan.
    public static function set(string $orderId, string $status, int $jumlah): void
    {
        Cache::put(self::key($orderId), ['status' => $status, 'jumlah' => $jumlah], now()->addDay());
    }

    /**
     * Isi satu fixture (charge, status, notification) untuk order tertentu.
     *
     * @return array<string, mixed>
     */
    public static function fixture(string $nama, string $orderId, int $jumlah, string $status = 'pending'): array
    {
        $isi = json_decode((string) file_get_contents(base_path("tests/Fixtures/midtrans/{$nama}.json")), true, flags: JSON_THROW_ON_ERROR);

        $isi['order_id'] = $orderId;
        $isi['gross_amount'] = $jumlah.'.00';

        if ($nama !== 'charge') {
            $isi['transaction_status'] = $status;
            $isi['status_code'] = self::STATUS[$status] ?? '200';
            if (in_array($status, ['settlement', 'capture'], true)) {
                $isi['settlement_time'] = now('Asia/Jakarta')->format('Y-m-d H:i:s');
            }
        }

        if ($nama === 'notification') {
            $isi['signature_key'] = MidtransSignature::buat($orderId, $isi['status_code'], $isi['gross_amount']);
        }

        return $isi;
    }

    // Nama kunci cache per order.
    private static function key(string $orderId): string
    {
        return "midtrans.fake.{$orderId}";
    }
}
