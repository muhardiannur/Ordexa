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
 * Galat diklasifikasi di PawoonException (kredensial ditolak, bisa diulang, atau lainnya).
 */
class PawoonClient
{
    /** Nama kunci yang nilainya rahasia, di permintaan maupun balasan. */
    private const KUNCI_RAHASIA = '/authorization|secret|token|password|client_id|application_id/i';

    private const SAMARAN = '[disamarkan]';

    private const PANJANG_CUPLIKAN = 500;

    // Ukuran halaman saat membaca daftar, dan batas halaman supaya perulangan pasti berhenti.
    private const PER_HALAMAN = 100;

    private const MAKS_HALAMAN = 200;

    // Penyaring untuk membuang rahasia dari teks galat.
    public function __construct(private readonly SaringRahasia $saring) {}

    // Tukar Application ID dan Secret Key jadi access token (OAuth2 client_credentials).
    /**
     * @return array{access_token: string, expires_in: int}
     *
     * @throws PawoonException
     */
    public function mintaToken(#[SensitiveParameter] string $applicationId, #[SensitiveParameter] string $secretKey): array
    {
        $balasan = $this->send('POST', '/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $applicationId,
            'client_secret' => $secretKey,
        ])->json();

        $token = $balasan['access_token'] ?? null;
        $berlaku = (int) ($balasan['expires_in'] ?? 0);

        if (! is_string($token) || $token === '' || $berlaku <= 0) {
            throw new PawoonException('Balasan token Pawoon tidak lengkap.', 502);
        }

        return ['access_token' => $token, 'expires_in' => $berlaku];
    }

    // Baca semua halaman satu endpoint daftar berdasarkan meta.total.
    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     *
     * @throws PawoonException
     */
    public function semuaHalaman(string $path, array $query, #[SensitiveParameter] string $accessToken): array
    {
        $semua = [];

        for ($halaman = 1; $halaman <= self::MAKS_HALAMAN; $halaman++) {
            $balasan = $this->send('GET', $path, $query + ['page' => $halaman, 'per_page' => self::PER_HALAMAN], $accessToken)->json();
            $baris = $balasan['data'] ?? null;

            if (! is_array($baris)) {
                throw new PawoonException("Balasan Pawoon untuk {$path} tidak berisi daftar.", 502);
            }

            $semua = [...$semua, ...array_values(array_filter($baris, 'is_array'))];

            // Tanpa meta.total tidak ada dasar berhenti selain halaman kosong; berhenti di halaman pertama akan memotong daftar.
            $total = $balasan['meta']['total'] ?? null;

            if ($baris === [] || (is_numeric($total) && count($semua) >= (int) $total)) {
                return $semua;
            }
        }

        throw new PawoonException("Daftar {$path} dari Pawoon terlalu panjang untuk dibaca.", 502);
    }

    // Pawoon menandai data terhapus lewat deleted_at; di contoh respons nilainya bisa teks "null".
    /** @param  array<string, mixed>  $baris */
    public static function belumDihapus(array $baris): bool
    {
        return in_array($baris['deleted_at'] ?? null, [null, '', 'null'], true);
    }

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

        if (config('pawoon.fake')) {
            if (app()->isProduction()) {
                throw new PawoonException('PAWOON_FAKE tidak boleh aktif di production.');
            }
            // Test memasang respons tiruannya sendiri.
            if (! app()->runningUnitTests()) {
                PawoonFake::install();
            }
        }

        // Siapkan permintaan, token dipasang bila ada. Pengalihan tidak diikuti supaya rahasia tidak terbawa.
        $request = Http::baseUrl((string) config('pawoon.base_url'))
            ->timeout((int) config('pawoon.timeout'))
            ->withoutRedirecting()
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
