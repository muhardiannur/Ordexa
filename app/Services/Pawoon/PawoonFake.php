<?php

namespace App\Services\Pawoon;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Respons tiruan Pawoon dari tests/Fixtures/pawoon/, untuk PAWOON_FAKE=true dan test.
 * Kredensial apa pun diterima, kecuali Secret Key "salah" yang ditolak supaya galat bisa dicoba.
 * Tidak pernah dipakai di production (dicegah di PawoonClient).
 */
final class PawoonFake
{
    public const SECRET_DITOLAK = 'salah';

    /** Produk induk bervarian di fixture produk. */
    private const INDUK_VARIAN = 'prd-006';

    /** path endpoint => nama fixture daftar. Transaksi dan pembayaran contoh tidak cocok dengan pesanan mana pun. */
    private const DAFTAR = [
        '/outlets' => 'outlets',
        '/company-sales-types' => 'sales-types',
        '/company-payment-methods' => 'payment-methods',
        '/products' => 'products',
        '/products/categories' => 'product-categories',
        '/transactions' => 'transactions',
    ];

    // Pasang balasan palsu untuk semua alamat Pawoon.
    public static function install(): void
    {
        Http::fake([
            parse_url((string) config('pawoon.base_url'), PHP_URL_HOST).'/*' => function (Request $request) {
                $path = (string) parse_url($request->url(), PHP_URL_PATH);

                if ($path === '/oauth/token') {
                    return ($request->data()['client_secret'] ?? null) === self::SECRET_DITOLAK
                        ? Http::response(['message' => 'Client authentication failed'], 401)
                        : Http::response(self::fixture('token'));
                }

                if (isset(self::DAFTAR[$path])) {
                    return Http::response(self::halaman(self::fixture(self::DAFTAR[$path])['data'], $request));
                }

                // Varian hanya ada untuk produk induk di fixture; produk lain kosong.
                if (preg_match('#^/products/([^/]+)/variants$#', $path, $cocok)) {
                    $varian = self::fixture('product-variants')['data'];

                    return Http::response(self::halaman($cocok[1] === self::INDUK_VARIAN ? $varian : [], $request));
                }

                // Submit Order: id transaksi tiruan berbentuk UUID seperti id Pawoon asli, diturunkan dari receipt_code supaya kiriman ulang menghasilkan id yang sama.
                if ($path === '/orders' && $request->method() === 'POST') {
                    $kode = (string) ($request->data()['data']['receipt_code'] ?? '');

                    return Http::response(['data' => ['id' => self::idTransaksi($kode)]]);
                }

                if (preg_match('#^/transactions/([^/]+)/payments$#', $path)) {
                    return Http::response(self::halaman(self::fixture('transaction-payments')['data'], $request));
                }

                // Produk yang ditandai punya opsi mendapat satu grup contoh.
                if (preg_match('#^/products/[^/]+/modifier-groups$#', $path)) {
                    return Http::response(self::halaman(self::fixture('modifier-groups')['data'], $request));
                }

                if (preg_match('#^/modifier-groups/[^/]+/modifiers$#', $path)) {
                    return Http::response(self::halaman(self::fixture('modifiers')['data'], $request));
                }

                // Endpoint yang belum punya tiruan ditolak, bukan diteruskan ke Pawoon asli.
                return Http::response(['message' => 'Belum ada respons tiruan.'], 404);
            },
        ]);
    }

    // Isi satu berkas fixture.
    /** @return array<string, mixed> */
    // Id transaksi berbentuk UUID (8-4-4-4-12) dari hash kode pesanan, jadi tetap sama untuk kode yang sama.
    public static function idTransaksi(string $kode): string
    {
        $h = md5('transaksi-'.$kode);

        return sprintf('%s-%s-%s-%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 12, 4), substr($h, 16, 4), substr($h, 20, 12));
    }

    public static function fixture(string $nama): array
    {
        return json_decode((string) file_get_contents(base_path("tests/Fixtures/pawoon/{$nama}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    // Potong daftar sesuai parameter page dan per_page, meniru pagination Pawoon.
    /**
     * @param  list<array<string, mixed>>  $semua
     * @return array<string, mixed>
     */
    private static function halaman(array $semua, Request $request): array
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = max(1, (int) ($query['per_page'] ?? 25));
        $isi = array_slice($semua, ($page - 1) * $perPage, $perPage);

        return ['data' => $isi, 'meta' => ['count' => count($isi), 'total' => count($semua), 'page' => $page, 'per_page' => $perPage]];
    }
}
