<?php

namespace App\Services\Midtrans;

use App\Logging\SaringRahasia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Satu klien Midtrans Core API (tanpa SDK) untuk QRIS langganan dan QRIS pesanan Customer.
 *
 * Server key hanya dipakai sebagai header Basic Auth; tidak pernah dicatat atau masuk pesan
 * galat. Data pribadi pelanggan tidak dikirim.
 */
class MidtransClient
{
    // Alamat API untuk uji coba dan untuk transaksi asli.
    public const SANDBOX_URL = 'https://api.sandbox.midtrans.com';

    public const PRODUCTION_URL = 'https://api.midtrans.com';

    // Penyaring untuk membuang rahasia dari teks galat.
    public function __construct(private readonly SaringRahasia $saring) {}

    // Pilih alamat sesuai mode di .env.
    public function baseUrl(): string
    {
        return config('midtrans.is_production') ? self::PRODUCTION_URL : self::SANDBOX_URL;
    }

    // Minta QRIS baru ke Midtrans untuk satu order.
    /**
     * @return array{qr_string: string, qr_url: ?string}
     *
     * @throws MidtransException
     */
    public function chargeQris(string $orderId, int $jumlah, int $menitBerlaku): array
    {
        $balasan = $this->send('post', '/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $jumlah],
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => ['expiry_duration' => $menitBerlaku, 'unit' => 'minute'],
        ]);

        // Midtrans membalas HTTP 200 walau menolak; yang menentukan status_code di isi balasan.
        $qr = $balasan['qr_string'] ?? null;
        if (($balasan['status_code'] ?? null) !== '201' || ! is_string($qr) || $qr === '') {
            $this->tolak('/v2/charge', $balasan);
        }

        // Alamat gambar QR dari Midtrans, bisa tidak ada.
        $url = collect($balasan['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        return ['qr_string' => $qr, 'qr_url' => is_string($url) ? $url : null];
    }

    /**
     * Status transaksi menurut Midtrans.
     *
     * @return array<string, mixed>
     *
     * @throws MidtransException
     */
    public function status(string $orderId): array
    {
        $path = '/v2/'.rawurlencode($orderId).'/status';
        $balasan = $this->send('get', $path);

        // Transaksi kedaluwarsa dibalas status_code 407 tetapi tetap berisi data transaksi.
        if (! is_string($balasan['transaction_status'] ?? null)) {
            $this->tolak($path, $balasan);
        }

        return $balasan;
    }

    // Satu pintu kirim permintaan, termasuk menangani koneksi putus.
    /** @return array<string, mixed> */
    private function send(string $method, string $path, array $data = []): array
    {
        $request = $this->request();

        try {
            $response = $method === 'get' ? $request->get($path) : $request->post($path, $data);
        } catch (StrayRequestException) {
            throw new MidtransException("Mode tiruan: belum ada respons tiruan untuk {$path}.");
        } catch (ConnectionException $e) {
            $pesan = 'Midtrans tidak bisa dihubungi: '.$this->saring->teks($e->getMessage());
            Log::warning('midtrans.koneksi_gagal', ['path' => $path, 'galat' => $pesan]);

            throw new MidtransException($pesan);
        }

        return $this->isi($response, $path);
    }

    // Siapkan permintaan HTTP berikut server key atau mode tiruan.
    private function request(): PendingRequest
    {
        $key = (string) config('midtrans.server_key');
        $fake = (bool) config('midtrans.fake');

        if ($fake) {
            if (app()->isProduction()) {
                throw new MidtransException('MIDTRANS_FAKE tidak boleh aktif di production.');
            }
            // Test memasang respons tiruannya sendiri.
            if (! app()->runningUnitTests()) {
                MidtransFake::install();
            }
        } elseif ($key === '') {
            throw new MidtransException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }

        $request = Http::baseUrl($this->baseUrl())
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(20);

        return $fake ? $request->preventStrayRequests() : $request;
    }

    // Ambil isi balasan; balasan tidak wajar dianggap ditolak.
    /** @return array<string, mixed> */
    private function isi(Response $response, string $path): array
    {
        $isi = $response->json();

        if (! $response->successful() || ! is_array($isi)) {
            $this->tolak($path, is_array($isi) ? $isi : [], $response->status());
        }

        return $isi;
    }

    // Catat penolakan ke log lalu lempar galat.
    /** @param  array<string, mixed>  $balasan */
    private function tolak(string $path, array $balasan, ?int $http = null): never
    {
        $kode = (int) ($balasan['status_code'] ?? $http ?? 0);
        $pesan = $this->saring->teks(mb_substr((string) ($balasan['status_message'] ?? '(balasan tanpa pesan)'), 0, 300));

        Log::warning('midtrans.ditolak', ['path' => $path, 'status' => $kode, 'pesan' => $pesan]);

        throw new MidtransException("Midtrans menolak {$path} ({$kode}): {$pesan}", $kode);
    }
}
