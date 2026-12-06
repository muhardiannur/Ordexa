<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** Tampilan halaman Sprint 1 di semua state, dengan data contoh dari tests/Support/halaman-contoh.php. */
class PageTest extends TestCase
{
    // "/" membaca paket dari database.
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.timezone' => 'Asia/Jakarta']);
        $this->withoutVite();
        Route::middleware('web')->group(base_path('tests/Support/halaman-contoh.php'));
    }

    public function test_semua_state_pratinjau_bisa_dirender_tanpa_style_dan_sisa_blade(): void
    {
        $states = $this->get('/pratinjau')->assertOk()->json();

        // Email memang memakai style tertanam (diuji di EmailTest).
        unset($states['email']);

        foreach ($states as $page => $list) {
            foreach ($list as $state) {
                View::flushState();
                $this->app['view']->share('errors', new ViewErrorBag);

                $html = $this->get("/pratinjau/{$page}/{$state}")->assertOk()->getContent();

                $this->assertDoesNotMatchRegularExpression('/<[a-z][^>]*\sstyle=/i', $html, "$page/$state memakai style=");
                $this->assertDoesNotMatchRegularExpression('/<x-|@(if|foreach|php|endif|js)\b|\{\{/', $html, "$page/$state menyisakan Blade");
            }
        }
    }

    public function test_beranda_tanpa_data_paket_menampilkan_keadaan_kosong(): void
    {
        $this->get('/')->assertOk()->assertSee('Paket belum tersedia')->assertDontSee('Rp149.000');
    }

    public function test_landing_menampilkan_paket_dari_data_dan_tautan_cta(): void
    {
        $this->get('/pratinjau/landing/isi')
            ->assertSee('Rp149.000')
            ->assertSee('Rekomendasi')
            ->assertSee('href="'.url('/daftar').'"', false)
            ->assertSee('href="'.url('/masuk').'"', false)
            ->assertSeeInOrder(['id="cara-kerja"', 'id="fitur"', 'id="integrasi-pos"', 'id="harga"', 'id="faq"'], false);

        // Judul tab hanya "Ordexa", ikonnya logo Mark.
        $this->get('/pratinjau/landing/isi')
            ->assertSee('<title>Ordexa</title>', false)
            ->assertSee('rel="icon" type="image/png" sizes="192x192" href="'.asset('images/favicon.png').'"', false);
        $this->assertSame([192, 192], array_slice(getimagesize(public_path('images/favicon.png')), 0, 2));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));

        // Semua pertanyaan FAQ tertutup saat halaman dibuka.
        $this->assertDoesNotMatchRegularExpression('/<details[^>]*\sopen(\s|>|=)/', $this->get('/pratinjau/landing/isi')->getContent());
    }

    public function test_masuk_menampilkan_galat_dan_mempertahankan_email(): void
    {
        $this->get('/pratinjau/masuk/salah')
            ->assertSee('Email atau kata sandi salah.')
            ->assertSee('value="dimas@kedairimbun.id"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.url('/masuk').'"', false);
    }

    public function test_hanya_kata_aksi_yang_menjadi_tautan_ajakan(): void
    {
        foreach (['masuk/kosong' => ['Belum punya akun?', 'Daftar'], 'daftar/kosong' => ['Sudah punya akun?', 'Masuk'], 'daftar-paket/belum' => ['Sudah punya akun?', 'Masuk']] as $path => [$kalimat, $aksi]) {
            $html = $this->get('/pratinjau/'.$path)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#<p[^>]*text-text-primary[^>]*>\s*'.preg_quote($kalimat, '#').'\s*<a [^>]*text-text-link[^>]*>\s*<span class="underline">'.$aksi.'</span>#', $html, $path);
        }
    }

    public function test_state_lupa_dan_atur_sandi(): void
    {
        $this->get('/pratinjau/lupa-sandi/terkirim')->assertSee('Cek email kamu')->assertSee('Tautan reset sudah dikirim ke')->assertDontSee('Kirim Tautan Reset')->assertDontSee('Simulasi');
        $this->get('/pratinjau/reset-sandi/tidak-valid')->assertSee('Minta Tautan Baru')->assertDontSee('name="password"', false);
        $this->get('/pratinjau/reset-sandi/berhasil')->assertSee('Kata sandi diperbarui')->assertDontSee('name="password"', false);
        $this->get('/pratinjau/reset-sandi/kosong')->assertSee('name="token" value="contoh"', false);
    }

    public function test_registrasi_galat_inline_dan_sandi_tidak_diisi_ulang(): void
    {
        $this->get('/pratinjau/daftar/galat')
            ->assertSee('Email ini sudah terdaftar.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Centang persetujuan')
            ->assertDontSee('type="password" value=', false);
    }

    public function test_pilih_paket_tombol_nonaktif_sampai_dipilih(): void
    {
        $belum = $this->get('/pratinjau/daftar-paket/belum')->assertSee('Belum ada paket dipilih')->getContent();
        $this->assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*\sdisabled/s', $belum);

        $terpilih = $this->get('/pratinjau/daftar-paket/terpilih')->assertSee('Paket Basic · 1 bulan')->getContent();
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*type="submit"[^>]*\sdisabled(\s|>|=)/s', $terpilih);
    }

    public function test_modal_qris_memakai_data_server_tanpa_tombol_simulasi(): void
    {
        $this->get('/pratinjau/daftar-paket/qris')
            ->assertSee('Bayar Langganan')
            ->assertSee('14:52')
            ->assertSee('LGN-0012-1')
            ->assertSee('a.n. Ordexa')
            ->assertDontSee('Simulasi');
    }

    public function test_langganan_per_status(): void
    {
        $this->get('/pratinjau/langganan/aktif')
            ->assertSee('Aktif sampai 30 Nov 2026 · 24 hari lagi')
            ->assertSee('1 - 30 Nov 2026')
            ->assertSee('Ubah Paket')
            ->assertDontSee('Tagihan belum dibayar');

        $this->get('/pratinjau/langganan/tenggang')
            ->assertSee('Masa Tenggang')
            ->assertSee('masa tenggang sampai 3 Des 2026')
            ->assertSee('Tagihan belum dibayar')
            ->assertSee('form="form-perpanjang"', false);

        $this->get('/pratinjau/langganan/berakhir')->assertSee('Dasbor dibatasi sampai langganan diperpanjang.')->assertSee('Perpanjang Sekarang');
        $this->get('/pratinjau/langganan/kosong')->assertSee('Belum ada tagihan');
        $this->get('/pratinjau/langganan/banyak')->assertSee('Menampilkan 1-7 dari 12 tagihan');
        $this->get('/pratinjau/langganan/ganti-paket')->assertSee('Paket Pro sudah aktif')->assertSee('12 menu · tanpa batas');
    }
}
