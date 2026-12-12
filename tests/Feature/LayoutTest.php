<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestView;
use RuntimeException;
use Tests\TestCase;

/** Layout dan halaman error (Sprint 1.2). */
class LayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.debug' => false]);
        View::share('errors', new ViewErrorBag);
        $this->withoutVite();
    }

    public function test_dasbor_owner_punya_header_lonceng_dan_drawer(): void
    {
        $view = $this->halaman('layouts.dashboard', ['userName' => 'Dimas Prasetyo', 'infoName' => 'Kedai Rimbun']);

        $view->assertSee('<title>Judul Uji · Ordexa</title>', false)
            ->assertSee('Subjudul uji')
            ->assertSee('Dimas Prasetyo')
            ->assertSee('Kedai Rimbun')
            ->assertSee('id="notification-panel"', false)
            ->assertSee('x-on:toggle-sidebar.window', false)
            ->assertSee('Tutup menu');
    }

    public function test_dasbor_super_admin_tanpa_lonceng_dan_panel_notifikasi(): void
    {
        $this->halaman('layouts.dashboard', ['role' => 'super-admin', 'userName' => 'Admin Ordexa'])
            ->assertDontSee('Panel Super Admin')
            ->assertSee('Paket Langganan')
            ->assertDontSee('notification-panel', false)
            ->assertDontSee('Pengaturan POS Kasir');
    }

    public function test_banner_setup_di_atas_header_sisanya_di_bawah_dan_maksimal_dua(): void
    {
        $this->halaman('layouts.dashboard', ['banners' => [
            ['jenis' => 'warning', 'message' => 'Pesan peringatan <b>'],
            ['jenis' => 'info', 'message' => 'Pesan info'],
            ['jenis' => 'info', 'message' => 'Pesan ketiga'],
            ['jenis' => 'setup', 'step' => 2, 'stepName' => 'Hubungkan POS Kasir'],
        ]])
            ->assertSeeInOrder(['Langkah 2 dari 5', 'Subjudul uji', 'Pesan peringatan', 'Isi halaman'])
            ->assertSee('Pesan peringatan &lt;b&gt;', false)
            ->assertSee('Pesan info')
            ->assertDontSee('Pesan ketiga');
    }

    public function test_toast_pindah_ke_bawah_selama_banner_setup_tampil(): void
    {
        $this->halaman('layouts.dashboard', ['banners' => [['jenis' => 'setup', 'step' => 1, 'stepName' => 'Lengkapi profil usaha']]])
            ->assertSee('bottom-4 sm:bottom-8', false)
            ->assertDontSee('top-20 ', false);
        $this->halaman('layouts.dashboard', ['banners' => [['jenis' => 'warning', 'message' => 'Awas']]])
            ->assertSee('top-20', false)
            ->assertDontSee('sm:bottom-8', false);
    }

    public function test_setiap_layout_merender_toast_dari_session_satu_kali(): void
    {
        session()->flash('toast', ['variant' => 'error', 'message' => 'Gagal menyimpan']);

        foreach (['layouts.public', 'layouts.auth', 'layouts.dashboard', 'layouts.customer'] as $layout) {
            $html = (string) $this->halaman($layout);

            $this->assertSame(1, substr_count($html, 'x-on:toast.window'), $layout);
            $this->assertSame(1, substr_count($html, 'Gagal menyimpan'), $layout);
            $this->assertStringContainsString("jenis: 'error'", $html, $layout);
        }
    }

    public function test_toast_dengan_varian_tak_dikenal_menjadi_info(): void
    {
        session()->flash('toast', ['variant' => 'sukses', 'message' => 'Halo']);

        $this->halaman('layouts.customer')->assertSee("jenis: 'info'", false);
    }

    public function test_session_toast_yang_bukan_array_diabaikan(): void
    {
        session()->flash('toast', 'teks biasa');

        $this->halaman('layouts.dashboard')->assertDontSee('teks biasa');
    }

    public function test_auth_split_punya_panel_dan_centered_punya_tautan_beranda(): void
    {
        $this->halaman('layouts.auth')
            ->assertSee('Daftarkan usahamu dalam dua langkah')
            ->assertDontSee('Kembali ke beranda');

        $this->halaman('layouts.auth', ['authVariant' => 'centered'])
            ->assertSee('Kembali ke beranda')
            ->assertDontSee('Daftarkan usahamu dalam dua langkah');
    }

    public function test_halaman_error_memakai_teks_sendiri_tanpa_membocorkan_detail(): void
    {
        Route::get('/uji-403', fn () => abort(403, 'alasan-internal'))->middleware('web');
        Route::get('/uji-429', fn () => abort(429))->middleware('web');
        Route::get('/uji-500', fn () => throw new RuntimeException('SECRET-KEY-BOCOR'))->middleware('web');

        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertDontSee('toast.window', false);
        $this->get('/uji-403')->assertForbidden()->assertSee('Akses ditolak')->assertDontSee('alasan-internal');
        $this->get('/uji-429')->assertStatus(429)->assertSee('Terlalu banyak percobaan');
        $this->get('/uji-500')->assertStatus(500)->assertSee('Terjadi gangguan')->assertDontSee('SECRET-KEY-BOCOR');
    }

    public function test_halaman_419_hanya_kembali_ke_alamat_aplikasi_sendiri(): void
    {
        Route::get('/uji-419', fn () => abort(419))->middleware('web');

        $this->get('/uji-419', ['referer' => url('/daftar')])
            ->assertStatus(419)
            ->assertSee('href="'.url('/daftar').'"', false);

        foreach (['https://contoh-jahat.test/x', url('/').'.jahat.test/x'] as $luar) {
            $this->get('/uji-419', ['referer' => $luar])->assertDontSee('jahat', false);
        }
    }

    private function halaman(string $layout, array $data = []): TestView
    {
        return $this->blade(<<<'BLADE'
            @extends($layout)
            @section('title', 'Judul Uji')
            @section('subtitle', 'Subjudul uji')
            @section('content')
                <p>Isi halaman</p>
            @endsection
            BLADE, ['layout' => $layout] + $data);
    }
}
