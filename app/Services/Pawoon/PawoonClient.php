<?php

namespace App\Services\Pawoon;

use App\Logging\SaringRahasia;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;

/**
 * HTTP client dasar Pawoon Open API. Semua panggilan Pawoon wajib lewat class ini.
 *
 * Kredensial, token, dan header Authorization tidak pernah dicatat atau masuk pesan galat:
 * yang dicatat hanya metode, path, status, dan cuplikan balasan yang sudah disaring.
 *
 * Mode tiruan (config pawoon.fake): hanya permintaan yang punya respons tiruan (Http::fake)
 * yang jalan. Pawoon tidak punya sandbox, jadi panggilan asli tidak boleh terjadi tanpa sengaja.
 *
 * Backend 2.2 menambahkan: OAuth2 client_credentials, baca semua halaman, klasifikasi galat,
 * dan respons tiruan dari tests/Fixtures/pawoon/.
 */
class PawoonClient
{
    /** Nama kunci yang nilainya rahasia, di permintaan maupun balasan. */
    private const KUNCI_RAHASIA = '/authorization|secret|token|password|client_id|application_id/i';

    private const SAMARAN = '[disamarkan]';

    private const PANJANG_CUPLIKAN = 500;

    // Penyaring untuk membuang rahasia dari teks galat.
    public function __construct(private readonly SaringRahasia $saring) {}

    // Satu pintu semua panggilan ke Pawoon.
    /**
     * @param  array<string, mixed>  $data  query untuk GET, isi JSON untuk metode lain
     *
     * @throws PawoonException
     */
    public function send(
        string $method,
        string $path,
        #[SensitiveParameter] array $data = [],
        #[SensitiveParameter] ?string $accessToken = null,
    ): Response {
        // Rapikan metode dan path, lalu kumpulkan nilai rahasia yang harus disamarkan.
        $method = strtoupper($method);
        $path = '/'.ltrim(strtok($path, '?') ?: '', '/');
        // Nilai rahasia yang dikirim dicari persis di balasan, apa pun nama kuncinya.
        $rahasia = array_filter([$accessToken, ...$this->nilaiRahasia($data)]);
        $mulai = hrtime(true);

        // Siapkan permintaan, token dipasang bila ada.
        $request = Http::baseUrl((string) config('pawoon.base_url'))
            ->timeout((int) config('pawoon.timeout'))
            ->acceptJson()
            ->asJson();

        if ($accessToken !== null) {
            $request->withToken($accessToken);
        }

        if (config('pawoon.fake')) {
            $request->preventStrayRequests();
        }

        // Kirim; gangguan koneksi diubah jadi galat yang aman dibaca.
        try {
            $response = $request->send($method, $path, $data === [] ? [] : [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (StrayRequestException) {
            throw new PawoonException("Mode tiruan: belum ada respons tiruan untuk {$method} {$path}.");
        } catch (ConnectionException $e) {
            $pesan = 'Pawoon tidak bisa dihubungi: '.$this->bersihkan($e->getMessage(), $rahasia);
            Log::warning('pawoon.koneksi_gagal', ['metode' => $method, 'path' => $path, 'galat' => $pesan]);

            throw new PawoonException($pesan);
        }

        // Catat hasil ke log tanpa isi permintaan.
        $konteks = [
            'metode' => $method,
            'path' => $path,
            'status' => $response->status(),
            'durasi_ms' => (int) ((hrtime(true) - $mulai) / 1_000_000),
        ];

        if ($response->successful()) {
            Log::info('pawoon.berhasil', $konteks);

            return $response;
        }

        $cuplikan = $this->cuplikan($response, $rahasia);
        Log::warning('pawoon.gagal', $konteks + ['balasan' => $cuplikan]);

        throw new PawoonException("Pawoon menolak {$method} {$path} (HTTP {$response->status()}): {$cuplikan}", $response->status());
    }

    // Kumpulkan nilai dari kunci yang bersifat rahasia, termasuk yang bersarang.
    /** @return list<string> */
    private function nilaiRahasia(#[SensitiveParameter] array $data): array
    {
        $nilai = [];

        foreach ($data as $kunci => $isi) {
            if (is_array($isi)) {
                $nilai = [...$nilai, ...$this->nilaiRahasia($isi)];
            } elseif (is_scalar($isi) && preg_match(self::KUNCI_RAHASIA, (string) $kunci)) {
                $nilai[] = (string) $isi;
            }
        }

        return $nilai;
    }

    /**
     * Pesan balasan yang aman. Jejak galat Pawoon (stack trace) tidak diambil.
     *
     * @param  array<int, string>  $rahasia
     */
    private function cuplikan(Response $response, #[SensitiveParameter] array $rahasia): string
    {
        $isi = $response->json();

        if (is_array($isi)) {
            // Hanya field penjelasan; field lain bisa memuat jejak galat dan isi permintaan.
            $penting = array_intersect_key($isi, array_flip(['message', 'error', 'error_description', 'errors', 'code']));
            $teks = $penting === [] ? '(balasan tanpa pesan)' : (string) json_encode($this->samarkanKunci($penting), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            $teks = $response->body() === '' ? '(balasan kosong)' : $response->body();
        }

        // Disaring dulu baru dipotong, supaya rahasia tidak tersisa separuh di ujung cuplikan.
        return mb_substr($this->bersihkan($teks, $rahasia), 0, self::PANJANG_CUPLIKAN);
    }

    // Ganti nilai rahasia di balasan berdasarkan nama kuncinya.
    private function samarkanKunci(array $data): array
    {
        foreach ($data as $kunci => $isi) {
            if (is_string($kunci) && preg_match(self::KUNCI_RAHASIA, $kunci)) {
                $data[$kunci] = self::SAMARAN;
            } elseif (is_array($isi)) {
                $data[$kunci] = $this->samarkanKunci($isi);
            }
        }

        return $data;
    }

    // Hapus nilai rahasia yang muncul di dalam teks.
    /** @param  array<int, string>  $rahasia */
    private function bersihkan(string $teks, #[SensitiveParameter] array $rahasia): string
    {
        foreach ($rahasia as $nilai) {
            if (strlen($nilai) >= 4) {
                $teks = str_replace([$nilai, rawurlencode($nilai)], self::SAMARAN, $teks);
            }
        }

        return $this->saring->teks($teks);
    }
}
