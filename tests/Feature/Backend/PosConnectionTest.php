<?php

namespace Tests\Feature\Backend;

use App\Enums\PosConnectionStatus;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pawoon\PawoonAuthService;
use App\Services\Pawoon\PawoonFake;
use App\Services\Pawoon\PawoonProductService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** T-04 Koneksi POS dan layanan Pawoon: alur hubungkan, putuskan, token, sinkron produk. */
class PosConnectionTest extends BillingTestCase
{
    private const APP_ID = 'APPID-UJI-7731-a9b8';

    private const SECRET = 'SECRET-UJI-rahasia-c4d2';

    private const TOKEN = 'token-tiruan-pawoon-bukan-token-asli';

    /** Balasan pengganti per path Pawoon; path lain dijawab PawoonFake. */
    private array $ganti = [];

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['open-api.pawoon.com/*' => function (Request $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            return isset($this->ganti[$path]) ? ($this->ganti[$path])($request) : null;
        }]);
        PawoonFake::install();
    }

    // Atur balasan satu path; null mengembalikan ke tiruan bawaan.
    private function pawoon(string $path, ?Closure $balasan): void
    {
        $this->ganti[$path] = $balasan;
    }

    private function balasGalat(int $kode): Closure
    {
        return fn () => Http::response(['message' => 'galat uji'], $kode);
    }

    private function kredensial(User $owner, string $secret = self::SECRET)
    {
        return $this->actingAs($owner)->post('/dashboard/pos/kredensial', ['application_id' => self::APP_ID, 'secret_key' => $secret]);
    }

    private function pengaturan(User $owner, array $ubah = [])
    {
        $outlet = PawoonFake::fixture('outlets')['data'][0]['id'];
        $tipe = collect(PawoonFake::fixture('sales-types')['data'])->firstWhere('name', 'Open API')['id'];
        $metode = collect(PawoonFake::fixture('payment-methods')['data'])->firstWhere('name', 'QRIS Ordexa')['id'];

        return $this->actingAs($owner)->post('/dashboard/pos/pengaturan', $ubah + [
            'id_outlet' => $outlet, 'id_tipe_penjualan' => $tipe, 'id_metode_bayar' => $metode,
        ]);
    }

    private function hubungkan(string $email = 'dimas@contoh.test'): User
    {
        // Keluar dulu supaya pendaftaran Owner berikutnya jalan sebagai tamu.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $owner = $this->ownerAktif(email: $email);
        $this->kredensial($owner)->assertRedirect('/dashboard/pos?langkah=outlet');
        $this->pengaturan($owner)->assertRedirect('/dashboard/pos')->assertSessionHasNoErrors();

        return $owner;
    }

    // Anggap onboarding sudah lewat, supaya B-06 tampil dan bukan header setup.
    private function tuntaskanSetup(User $owner): void
    {
        Tenant::query()->whereKey($owner->id_tenant)->update(['setup_selesai_pada' => now()]);
        $owner->unsetRelation('tenant');
    }

    // Jalankan sesuatu sebagai tenant milik Owner.
    private function sebagai(User $owner, Closure $kerja): mixed
    {
        return app(TenantContext::class)->run($owner->id_tenant, $kerja);
    }

    private function integrasi(User $owner): ?PosIntegration
    {
        return $this->sebagai($owner, fn () => PosIntegration::query()->first());
    }

    private function mentah(User $owner): ?object
    {
        return DB::table('pos_integrations')->where('id_tenant', $owner->id_tenant)->first();
    }

    private function assertTanpaRahasia(string $teks): void
    {
        foreach ([self::APP_ID, self::SECRET, self::TOKEN] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $teks);
        }
    }

    // Cek notifikasi berkala yang menyela sebelum halaman dimuat tidak boleh menghilangkan banner dan toast sukses.
    public function test_permintaan_latar_tidak_menghabiskan_pesan_berhasil_terhubung(): void
    {
        $owner = $this->hubungkan();
        $this->tuntaskanSetup($owner);
        $this->actingAs($owner)->getJson('/dashboard/notifikasi')->assertOk();

        $halaman = $this->get('/dashboard/pos')->assertOk()->assertSee('Pawoon berhasil terhubung');
        $this->assertSame('success', collect($halaman->viewData('banners'))->filter()->first()['jenis']);
    }

    public function test_awal_belum_terhubung_menampilkan_form(): void
    {
        $this->actingAs($this->ownerAktif())->get('/dashboard/pos')
            ->assertOk()
            ->assertViewHas('mode', 'form')
            ->assertViewHas('status', 'belum_terhubung')
            ->assertViewHas('secretKeyAkhir', null);
    }

    public function test_alur_hubungkan_sampai_terhubung_tanpa_membocorkan_rahasia(): void
    {
        $log = storage_path('logs/uji-pos.log');
        @unlink($log);
        config(['logging.default' => 'uji-pos', 'logging.channels.uji-pos' => ['driver' => 'single', 'path' => $log]]);
        $owner = $this->ownerAktif();

        // Langkah 1: kredensial diverifikasi tetapi belum masuk database, dan di sesi sudah terenkripsi.
        $this->kredensial($owner)->assertRedirect('/dashboard/pos?langkah=outlet');
        $this->assertNull($this->mentah($owner));
        $this->assertTanpaRahasia(serialize(session()->all()));

        // Langkah 2: hanya metode bayar buatan sendiri yang ditawarkan.
        $halaman = $this->get('/dashboard/pos?langkah=outlet')->assertOk()->assertViewHas('mode', 'outlet')->assertViewHas('metodeKosong', false);
        $this->assertSame(['QRIS Ordexa'], array_column($halaman->viewData('pilihan')['metode'], 'nama'));
        $this->assertCount(2, $halaman->viewData('pilihan')['outlet']);
        $this->assertNull($halaman->viewData('terpilih')['id_outlet']);
        $this->assertNotNull($halaman->viewData('terpilih')['id_tipe_penjualan']);
        $this->assertTanpaRahasia($halaman->getContent());

        $this->pengaturan($owner)->assertRedirect('/dashboard/pos')->assertSessionHas('toast.message', 'Pawoon berhasil terhubung');

        $integrasi = $this->integrasi($owner);
        $this->assertSame(PosConnectionStatus::Terhubung, $integrasi->status_koneksi);
        $this->assertSame(self::SECRET, $integrasi->secret_key_terenkripsi);
        $this->assertSame('Kedai Rimbun - Kaliurang', $integrasi->nama_outlet_pos);
        $this->assertSame('Open API', $integrasi->nama_tipe_penjualan_pos);
        $this->assertSame('QRIS Ordexa', $integrasi->nama_metode_bayar_qris_pos);
        $this->assertTrue($integrasi->token_kedaluwarsa->isAfter(now()->addDays(360)));
        $this->assertTanpaRahasia(implode('|', (array) $this->mentah($owner)));
        $this->assertTanpaRahasia($integrasi->toJson());
        $this->assertNull(session('pos_verifikasi'));

        $this->tuntaskanSetup($owner);
        $ringkasan = $this->get('/dashboard/pos')->assertOk()->assertViewHas('mode', 'ringkasan')->assertViewHas('secretKeyAkhir', 'c4d2');
        $this->assertTanpaRahasia($ringkasan->getContent());
        $this->assertSame('Impor Menu', collect($ringkasan->viewData('banners'))->filter()->first()['actionLabel']);

        $isiLog = (string) file_get_contents($log);
        $this->assertStringContainsString('pawoon.berhasil', $isiLog);
        $this->assertTanpaRahasia($isiLog);
        @unlink($log);
    }

    public function test_secret_salah_tidak_menyimpan_apa_pun(): void
    {
        $owner = $this->ownerAktif();

        $this->kredensial($owner, PawoonFake::SECRET_DITOLAK)
            ->assertRedirect('/dashboard/pos?ubah=1')
            ->assertSessionHasErrors('koneksi');

        $this->assertNull($this->mentah($owner));
        $this->assertNull(session('pos_verifikasi'));
        $this->assertStringNotContainsString(self::APP_ID, serialize(session()->all()));
    }

    public function test_validasi_gagal_tidak_menyimpan_kredensial_di_sesi(): void
    {
        $this->actingAs($this->ownerAktif())
            ->post('/dashboard/pos/kredensial', ['application_id' => '', 'secret_key' => self::SECRET])
            ->assertSessionHasErrors('application_id');

        $this->assertTanpaRahasia(serialize(session()->all()));
    }

    public function test_ganti_kredensial_yang_gagal_tidak_mengganggu_koneksi_lama(): void
    {
        $owner = $this->hubungkan();
        $sebelum = (array) $this->mentah($owner);

        $this->kredensial($owner, PawoonFake::SECRET_DITOLAK)->assertSessionHasErrors('koneksi');
        $this->assertSame($sebelum, (array) $this->mentah($owner));

        // Berhasil diverifikasi tetapi ditinggal di langkah 2: database juga belum berubah.
        $this->kredensial($owner, 'secret-pengganti-999');
        $this->assertSame($sebelum, (array) $this->mentah($owner));

        $this->pengaturan($owner)->assertSessionHasNoErrors();
        $this->assertSame('secret-pengganti-999', $this->integrasi($owner)->secret_key_terenkripsi);
        $this->assertSame(1, DB::table('pos_integrations')->count());
    }

    public function test_langkah_outlet_butuh_verifikasi_yang_masih_berlaku_dan_milik_tenant_sendiri(): void
    {
        $satu = $this->ownerAktif();
        $dua = $this->ownerAktif(email: 'sari@contoh.test');

        $this->actingAs($satu)->get('/dashboard/pos?langkah=outlet')->assertRedirect('/dashboard/pos?ubah=1');
        $this->pengaturan($satu)->assertRedirect('/dashboard/pos?ubah=1');

        // Sesi yang sama dipakai akun lain: kredensial tenant pertama tidak boleh terpakai.
        $this->kredensial($satu);
        $this->pengaturan($dua)->assertRedirect('/dashboard/pos?ubah=1');

        $this->kredensial($satu);
        $this->travel(31)->minutes();
        $this->pengaturan($satu)->assertRedirect('/dashboard/pos?ubah=1');

        $this->assertSame(0, DB::table('pos_integrations')->count());
    }

    public function test_pilihan_yang_tidak_ada_di_pawoon_atau_kosong_ditolak(): void
    {
        $owner = $this->ownerAktif();
        $this->kredensial($owner);

        $this->pengaturan($owner, ['id_outlet' => 'outlet-karangan'])->assertSessionHasErrors('id_outlet');
        // Metode non-custom tidak bisa dipaksa lewat isian.
        $debit = collect(PawoonFake::fixture('payment-methods')['data'])->firstWhere('name', 'Debit')['id'];
        $this->pengaturan($owner, ['id_metode_bayar' => $debit])->assertSessionHasErrors('id_metode_bayar');
        $this->pengaturan($owner, ['id_tipe_penjualan' => ''])->assertSessionHasErrors('id_tipe_penjualan');

        $this->assertNull($this->mentah($owner));
    }

    public function test_kartu_dan_tunai_bawaan_tidak_ditawarkan(): void
    {
        $owner = $this->ownerAktif();
        $this->kredensial($owner);
        $metode = collect(PawoonFake::fixture('payment-methods')['data']);

        $this->get('/dashboard/pos?langkah=outlet')->assertOk()
            ->assertViewHas('pilihan', fn (array $pilihan) => array_column($pilihan['metode'], 'nama') === ['QRIS Ordexa']);

        // Isian yang dipaksa dari luar daftar tetap ditolak.
        foreach (['Tunai', 'Kartu'] as $nama) {
            $this->pengaturan($owner, ['id_metode_bayar' => $metode->firstWhere('name', $nama)['id']])
                ->assertSessionHasErrors('id_metode_bayar');
        }
    }

    public function test_tanpa_metode_bayar_sendiri_halaman_menandai_kosong(): void
    {
        $this->pawoon('/company-payment-methods', fn () => Http::response(['data' => [['id' => 'x', 'name' => 'Debit', 'type' => 'card']], 'meta' => ['total' => 1]]));
        $owner = $this->ownerAktif();
        $this->kredensial($owner);

        $this->get('/dashboard/pos?langkah=outlet')->assertOk()->assertViewHas('metodeKosong', true)->assertSee('Muat ulang daftar');
    }

    public function test_pawoon_terganggu_di_langkah_outlet_bisa_dimuat_ulang(): void
    {
        $owner = $this->ownerAktif();
        $this->kredensial($owner);
        $this->pawoon('/outlets', $this->balasGalat(500));

        $this->get('/dashboard/pos?langkah=outlet')->assertOk()
            ->assertViewHas('metodeKosong', false)
            ->assertViewHas('galatMuat', fn ($galat) => filled($galat) && ! str_contains($galat, 'galat uji'));
        $this->pengaturan($owner)->assertRedirect('/dashboard/pos?langkah=outlet')->assertSessionHasErrors('koneksi');

        $this->pawoon('/outlets', null);
        $this->pengaturan($owner)->assertSessionHasNoErrors();

        // Token yang ditolak berarti verifikasi harus diulang dari form.
        $this->kredensial($owner);
        $this->pawoon('/outlets', $this->balasGalat(401));
        $this->get('/dashboard/pos?langkah=outlet')->assertRedirect('/dashboard/pos?ubah=1');
        $this->assertNull(session('pos_verifikasi'));
    }

    public function test_putuskan_menghapus_rahasia_dan_menyimpan_pilihan_serta_produk(): void
    {
        $owner = $this->hubungkan();
        $this->sebagai($owner, fn () => app(PawoonProductService::class)->sinkron(PosIntegration::query()->firstOrFail()));

        $this->actingAs($owner)->delete('/dashboard/pos')
            ->assertRedirect('/dashboard/pos')
            ->assertSessionMissing('toast');

        $baris = $this->mentah($owner);
        $this->assertNull($baris->application_id_terenkripsi);
        $this->assertNull($baris->secret_key_terenkripsi);
        $this->assertNull($baris->access_token_terenkripsi);
        $this->assertNull($baris->token_kedaluwarsa);
        $this->assertSame('nonaktif', $baris->status_koneksi);
        $this->assertSame('Kedai Rimbun - Kaliurang', $baris->nama_outlet_pos);
        $this->assertSame(9, DB::table('pos_products')->count());

        $this->tuntaskanSetup($owner);
        $halaman = $this->get('/dashboard/pos')->assertOk()->assertViewHas('mode', 'ringkasan')->assertViewHas('secretKeyAkhir', null);
        $this->assertSame('Hubungkan Lagi', collect($halaman->viewData('banners'))->filter()->first()['actionLabel']);
        // Kartu kredensial menyediakan isian kosong, jadi bisa dihubungkan langsung dari sana.
        $halaman->assertSee('name="application_id"', false)->assertSee('name="secret_key"', false)
            ->assertSee('dashboard/pos/kredensial', false)->assertDontSee('Ganti Kredensial')
            // Teks bantu di bawah judul tampil juga saat belum tersimpan.
            ->assertSee('Tersimpan terenkripsi dan tidak ditampilkan utuh.');

        // Hubungkan lagi: outlet lama dipilihkan.
        $this->kredensial($owner);
        $this->get('/dashboard/pos?langkah=outlet')->assertViewHas('terpilih', fn ($t) => $t['id_outlet'] === $baris->id_outlet_pos);
        $this->pengaturan($owner)->assertSessionHasNoErrors();
        $this->assertSame(PosConnectionStatus::Terhubung, $this->integrasi($owner)->status_koneksi);
    }

    public function test_putuskan_saat_belum_terhubung_tidak_membuat_apa_pun(): void
    {
        $owner = $this->ownerAktif();

        $this->actingAs($owner)->delete('/dashboard/pos')->assertRedirect('/dashboard/pos')->assertSessionMissing('toast');

        $this->assertNull($this->mentah($owner));
    }

    public function test_kredensial_tidak_terbaca_menjadi_gagal_dan_bisa_ditimpa(): void
    {
        $owner = $this->hubungkan();
        // Meniru APP_KEY berganti: isi kolom tidak bisa didekripsi.
        DB::table('pos_integrations')->update(['application_id_terenkripsi' => 'rusak', 'secret_key_terenkripsi' => 'rusak', 'access_token_terenkripsi' => 'rusak']);

        $this->actingAs($owner)->get('/dashboard/pos')->assertOk()->assertViewHas('status', 'gagal')->assertViewHas('secretKeyAkhir', null);

        $this->kredensial($owner);
        $this->pengaturan($owner)->assertSessionHasNoErrors();
        $this->assertSame(PosConnectionStatus::Terhubung, $this->integrasi($owner)->status_koneksi);
        $this->assertSame(self::SECRET, $this->integrasi($owner)->secret_key_terenkripsi);

        DB::table('pos_integrations')->update(['secret_key_terenkripsi' => 'rusak']);
        $this->delete('/dashboard/pos')->assertRedirect('/dashboard/pos');
        $this->assertSame('nonaktif', $this->mentah($owner)->status_koneksi);
    }

    public function test_perpanjang_token_hanya_untuk_yang_hampir_kedaluwarsa(): void
    {
        $owner = $this->hubungkan();
        $this->pawoon('/oauth/token', fn () => Http::response(['access_token' => 'token-baru', 'expires_in' => 31536000]));

        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame(self::TOKEN, $this->integrasi($owner)->access_token_terenkripsi);

        DB::table('pos_integrations')->update(['token_kedaluwarsa' => now()->addDays(10)]);
        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame('token-baru', $this->integrasi($owner)->access_token_terenkripsi);
        $this->assertTrue($this->integrasi($owner)->token_kedaluwarsa->isAfter(now()->addDays(360)));
    }

    public function test_perpanjang_token_membedakan_gangguan_sementara_dan_kredensial_ditolak(): void
    {
        $owner = $this->hubungkan();
        DB::table('pos_integrations')->update(['token_kedaluwarsa' => now()->addDays(10)]);

        // Gangguan sementara, token masih berlaku: tetap Terhubung.
        $this->pawoon('/oauth/token', $this->balasGalat(500));
        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame(PosConnectionStatus::Terhubung, $this->integrasi($owner)->status_koneksi);

        $this->pawoon('/oauth/token', $this->balasGalat(401));
        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame(PosConnectionStatus::Gagal, $this->integrasi($owner)->status_koneksi);

        // Koneksi Gagal pulih sendiri begitu Pawoon menerima lagi.
        $this->pawoon('/oauth/token', null);
        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame(PosConnectionStatus::Terhubung, $this->integrasi($owner)->status_koneksi);

        // Token sudah habis dan Pawoon terganggu: Gagal.
        DB::table('pos_integrations')->update(['token_kedaluwarsa' => now()->subMinute()]);
        $this->pawoon('/oauth/token', $this->balasGalat(503));
        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();
        $this->assertSame(PosConnectionStatus::Gagal, $this->integrasi($owner)->status_koneksi);
    }

    public function test_perpanjang_token_melewati_nonaktif_dan_tidak_berhenti_karena_satu_tenant_rusak(): void
    {
        $rusak = $this->hubungkan();
        $sehat = $this->hubungkan('sari@contoh.test');
        $mati = $this->hubungkan('budi@contoh.test');
        $this->actingAs($mati)->delete('/dashboard/pos');
        app(TenantContext::class)->forget();

        DB::table('pos_integrations')->update(['token_kedaluwarsa' => now()->addDay()]);
        DB::table('pos_integrations')->where('id_tenant', $rusak->id_tenant)->update(['secret_key_terenkripsi' => 'rusak']);
        $this->pawoon('/oauth/token', fn () => Http::response(['access_token' => 'token-baru', 'expires_in' => 31536000]));

        $this->artisan('ordexa:perpanjang-token-pos')->assertSuccessful();

        $this->assertSame(PosConnectionStatus::Gagal->value, $this->mentah($rusak)->status_koneksi);
        $this->assertSame('token-baru', $this->integrasi($sehat)->access_token_terenkripsi);
        $this->assertNull($this->mentah($mati)->access_token_terenkripsi);
        $this->assertSame('nonaktif', $this->mentah($mati)->status_koneksi);
    }

    public function test_hasil_dari_kredensial_lama_tidak_menimpa_pemutusan_owner(): void
    {
        $owner = $this->hubungkan();
        $basi = $this->integrasi($owner);
        $this->actingAs($owner)->delete('/dashboard/pos');

        $this->sebagai($owner, function () use ($basi): void {
            // Kredensial sudah terbaca sebelum Owner memutus, balasan token datang sesudahnya.
            $basi->secret_key_terenkripsi;
            app(PawoonAuthService::class)->perpanjang($basi);
        });

        $this->assertSame('nonaktif', $this->mentah($owner)->status_koneksi);
        $this->assertNull($this->mentah($owner)->access_token_terenkripsi);
    }

    public function test_sinkron_produk_memakai_cache_dan_menandai_yang_baru(): void
    {
        $owner = $this->hubungkan();
        $sinkron = fn () => $this->sebagai($owner, fn () => app(PawoonProductService::class)->sinkron(PosIntegration::query()->firstOrFail()));

        $this->assertSame(['total' => 7, 'baru' => 0, 'harga' => []], $sinkron());
        $this->sebagai($owner, function (): void {
            $this->assertFalse(PosProduct::query()->where('nama', 'Biji Kopi 1 kg')->exists());
            $this->assertNull(PosProduct::query()->where('nama', 'Air Mineral')->firstOrFail()->nama_kategori);
        });

        // 250 produk: daftar dibaca lintas halaman.
        $banyak = array_map(fn (int $i) => ['id' => "baru-{$i}", 'name' => "Produk {$i}", 'price' => '1000', 'sellable' => true], range(1, 250));
        $this->pawoon('/products', function (Request $request) use ($banyak) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return Http::response(['data' => array_slice($banyak, ($query['page'] - 1) * 100, 100), 'meta' => ['total' => 250]]);
        });

        $this->assertSame(['total' => 250, 'baru' => 250, 'harga' => []], $sinkron());
        $this->assertSame(['total' => 250, 'baru' => 0, 'harga' => []], $sinkron());
        $this->assertSame(259, DB::table('pos_products')->count());
        $this->assertSame(9, DB::table('pos_products')->whereNotNull('hilang_sejak')->count());
    }

    public function test_token_ditolak_saat_dipakai_diperbarui_sekali(): void
    {
        $owner = $this->hubungkan();
        $panggilan = 0;
        $this->pawoon('/products', function () use (&$panggilan) {
            return ++$panggilan === 1 ? Http::response([], 401) : Http::response(['data' => [], 'meta' => ['total' => 0]]);
        });

        $this->sebagai($owner, fn () => app(PawoonProductService::class)->sinkron(PosIntegration::query()->firstOrFail()));

        $this->assertSame(2, $panggilan);
        $this->assertSame(PosConnectionStatus::Terhubung, $this->integrasi($owner)->status_koneksi);
    }

    public function test_tenant_lain_tidak_melihat_atau_memutus_koneksi(): void
    {
        $satu = $this->hubungkan();
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $dua = $this->ownerAktif(email: 'sari@contoh.test');
        $sebelum = (array) $this->mentah($satu);

        $this->actingAs($dua)->get('/dashboard/pos')->assertViewHas('status', 'belum_terhubung')->assertViewHas('namaOutlet', null);
        $this->delete('/dashboard/pos');

        $this->assertSame($sebelum, (array) $this->mentah($satu));
    }

    public function test_percobaan_hubungkan_dibatasi_per_menit(): void
    {
        $owner = $this->ownerAktif();

        foreach (range(1, 10) as $i) {
            $this->kredensial($owner, PawoonFake::SECRET_DITOLAK)->assertRedirect();
        }

        $this->kredensial($owner)->assertTooManyRequests();
    }
}
