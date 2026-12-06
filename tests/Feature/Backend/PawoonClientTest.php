<?php

namespace Tests\Feature\Backend;

use App\Services\Pawoon\PawoonClient;
use App\Services\Pawoon\PawoonException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** PawoonClient: kredensial dan token tidak pernah masuk log atau pesan galat. */
class PawoonClientTest extends TestCase
{
    private const SECRET = 'SECRET-PAWOON-abc123XYZ';

    private const APP_ID = 'APPID-PAWOON-987654';

    private const TOKEN = 'TOKENPAWOON-qwerty-0000111122';

    private string $log;

    protected function setUp(): void
    {
        parent::setUp();

        // Channel tanpa penyaring global: yang diuji adalah penyaringan klien itu sendiri.
        $this->log = storage_path('logs/uji-pawoon.log');
        @unlink($this->log);
        config([
            'logging.default' => 'uji-pawoon',
            'logging.channels.uji-pawoon' => ['driver' => 'single', 'path' => $this->log],
            'pawoon.fake' => true,
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->log);

        parent::tearDown();
    }

    public function test_permintaan_berhasil_mengirim_token_tetapi_tidak_mencatatnya(): void
    {
        Http::fake(['*/outlets*' => Http::response(['data' => []])]);

        app(PawoonClient::class)->send('get', 'outlets', ['page' => 1], self::TOKEN);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && str_starts_with($r->url(), 'https://open-api.pawoon.com/outlets?page=1'));
        $this->assertStringContainsString('pawoon.berhasil', $this->isiLog());
        $this->assertBebasRahasia($this->isiLog());
    }

    // Daftar bermeta total dibaca sampai jumlahnya cukup; tanpa meta.total dibaca sampai halaman kosong.
    public function test_semua_halaman_dibaca_dengan_atau_tanpa_meta_total(): void
    {
        $baris = fn (int $dari, int $sampai) => array_map(fn ($i) => ['id' => "p{$i}"], range($dari, $sampai));
        $halaman = fn (Request $r) => (int) ($r->data()['page'] ?? 1);

        // Dengan total: dua halaman, berhenti begitu terkumpul.
        // Path dibedakan karena stub pertama untuk satu path tetap berlaku bila Http::fake dipanggil lagi.
        Http::fake([
            '*/dengan-total*' => fn (Request $r) => Http::response(
                ['data' => $halaman($r) === 1 ? $baris(1, 3) : $baris(4, 5), 'meta' => ['total' => 5]]
            ),
            '*/tanpa-total*' => fn (Request $r) => Http::response(
                ['data' => match ($halaman($r)) { 1 => $baris(1, 3), 2 => $baris(4, 5), default => []}]
            ),
        ]);

        $this->assertCount(5, app(PawoonClient::class)->semuaHalaman('/dengan-total', [], self::TOKEN));
        Http::assertSentCount(2);

        // Tanpa meta: tidak boleh berhenti di halaman pertama, harus sampai halaman kosong.
        $this->assertCount(5, app(PawoonClient::class)->semuaHalaman('/tanpa-total', [], self::TOKEN));
    }

    public function test_galat_yang_memantulkan_kredensial_disaring_dari_log_dan_pesan(): void
    {
        // Meniru Pawoon: kredensial salah dibalas JSON berisi stack trace dan isi permintaan.
        Http::fake(['*/oauth/token' => Http::response([
            'message' => 'Client '.self::APP_ID.' dengan secret '.self::SECRET.' tidak dikenal',
            'error' => ['client_secret' => self::SECRET, 'detail' => 'Authorization: Bearer '.self::TOKEN],
            'trace' => [['file' => 'x.php', 'args' => [self::SECRET, self::APP_ID]]],
        ], 401)]);

        $galat = $this->tangkap(fn () => app(PawoonClient::class)->send('POST', '/oauth/token', [
            'grant_type' => 'client_credentials', 'client_id' => self::APP_ID, 'client_secret' => self::SECRET,
        ], self::TOKEN));

        $this->assertSame(401, $galat->status);
        $this->assertStringContainsString('HTTP 401', $galat->getMessage());
        $this->assertStringContainsString('tidak dikenal', $galat->getMessage());
        $this->assertStringNotContainsString('x.php', $galat->getMessage().$this->isiLog());
        $this->assertNull($galat->getPrevious());
        $this->assertBebasRahasia($galat->getMessage().$this->isiLog().$galat->getTraceAsString());

        // Argumen klien di jejak galat harus tersembunyi (#[SensitiveParameter]). Hanya frame
        // PawoonClient yang diperiksa: frame test sendiri memang memegang data tiruan.
        $frame = array_values(array_filter($galat->getTrace(), fn (array $f) => ($f['class'] ?? '') === PawoonClient::class));
        $this->assertNotEmpty($frame);
        foreach ($frame as $f) {
            $this->assertBebasRahasia(print_r($f['args'] ?? [], true));
        }
    }

    public function test_balasan_bukan_json_disaring_sebelum_dipotong(): void
    {
        // Rahasia berada tepat di batas potong 500 karakter.
        Http::fake(['*' => Http::response(str_repeat('x', 490).self::SECRET.' selesai', 500)]);

        $galat = $this->tangkap(fn () => app(PawoonClient::class)->send('POST', '/orders', ['client_secret' => self::SECRET]));

        $this->assertStringNotContainsString('SECRET-PAW', $galat->getMessage().$this->isiLog());
    }

    public function test_server_tidak_bisa_dihubungi(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28 untuk https://open-api.pawoon.com/outlets?access_token='.self::TOKEN));

        $galat = $this->tangkap(fn () => app(PawoonClient::class)->send('GET', '/outlets', [], self::TOKEN));

        $this->assertNull($galat->status);
        $this->assertStringContainsString('tidak bisa dihubungi', $galat->getMessage());
        $this->assertBebasRahasia($galat->getMessage().$this->isiLog());
    }

    public function test_mode_tiruan_tidak_pernah_memanggil_pawoon_asli(): void
    {
        Http::fake(['*/outlets*' => Http::response([])]);

        $galat = $this->tangkap(fn () => app(PawoonClient::class)->send('POST', '/orders', ['x' => 1], self::TOKEN));

        $this->assertStringContainsString('Mode tiruan', $galat->getMessage());
        Http::assertNothingSent();
    }

    private function tangkap(callable $aksi): PawoonException
    {
        try {
            $aksi();
        } catch (PawoonException $e) {
            return $e;
        }

        $this->fail('PawoonException tidak dilempar');
    }

    private function isiLog(): string
    {
        return is_file($this->log) ? file_get_contents($this->log) : '';
    }

    private function assertBebasRahasia(string $teks): void
    {
        foreach ([self::SECRET, self::APP_ID, self::TOKEN] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $teks);
        }
    }
}
