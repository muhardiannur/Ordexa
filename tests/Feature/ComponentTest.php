<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestView;
use Illuminate\View\ViewException;
use Tests\TestCase;

/** Perilaku komponen dasar (Sprint 1.1) yang tidak boleh rusak diam-diam. */
class ComponentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::share('errors', new ViewErrorBag);
    }

    public function test_semua_ikon_bisa_dirender(): void
    {
        $files = glob(resource_path('svg/icons/*.svg'));
        $this->assertCount(69, $files);

        foreach ($files as $file) {
            $name = basename($file, '.svg');
            $this->blade('<x-icon :name="$name" />', ['name' => $name])
                ->assertSee('data-icon="'.$name.'"', false);
        }
    }

    public function test_ikon_menolak_nama_tak_dikenal_dan_path_traversal(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-icon name="../../../.env" />');
    }

    public function test_input_rahasia_tidak_pernah_merender_nilai_utuh(): void
    {
        $this->flashOldInput(['secret' => 'RAHASIA-UTUH-1234']);

        $this->blade('<x-form.secret-input name="secret" label="Secret Key" saved last4="RAHASIA-UTUH-d4f1" />')
            ->assertSee('d4f1')
            ->assertDontSee('RAHASIA')
            ->assertDontSee('<input', false);

        $this->blade('<x-form.secret-input name="secret" label="Secret Key" />')
            ->assertSee('type="password"', false)
            ->assertDontSee('RAHASIA');
    }

    public function test_input_kata_sandi_tidak_diisi_ulang(): void
    {
        $this->flashOldInput(['password' => 'kata-sandi-lama', 'email' => 'a@b.test']);

        $this->blade('<x-form.input name="password" type="password" />')->assertDontSee('kata-sandi-lama');
        $this->blade('<x-form.input name="email" />')->assertSee('value="a@b.test"', false);
    }

    public function test_input_menampilkan_galat_dari_error_bag(): void
    {
        View::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'jam.senin' => ['Jam wajib diisi.'],
        ])));

        $this->blade('<x-form.input name="jam[senin]" />')
            ->assertSee('Jam wajib diisi.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="jam-senin-help"', false);
    }

    public function test_input_meloloskan_nilai_dengan_escape(): void
    {
        $this->blade('<x-form.input name="nama" :value="$v" />', ['v' => '"><script>alert(1)</script>'])
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_pagination_tersembunyi_bila_satu_halaman(): void
    {
        $this->pagination(total: 5, page: 1)->assertDontSee('Menampilkan');
    }

    public function test_pagination_meringkas_nomor_dan_menjaga_filter(): void
    {
        $this->pagination(total: 213, page: 20, query: ['tab' => 'gagal'])
            ->assertSee('Menampilkan 96-100 dari 213 pesanan')
            ->assertSee('tab=gagal&amp;page=21', false)
            ->assertSee('…')
            ->assertSee('aria-label="Halaman 43"', false)
            ->assertDontSee('aria-label="Halaman 10"', false);
    }

    public function test_tautan_nonaktif_tidak_punya_href(): void
    {
        $this->blade('<x-action.button href="/tujuan" disabled>Impor</x-action.button>')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee('href="/tujuan"', false);
    }

    public function test_tombol_loading_nonaktif(): void
    {
        $this->blade('<x-action.button loading>Simpan</x-action.button>')
            ->assertSee('aria-busy="true"', false)
            ->assertSee('disabled', false)
            ->assertSee('Memproses…');
    }

    public function test_status_pill_pos_memakai_label_dokumen(): void
    {
        $this->blade('<x-feedback.status-pill-pos status="gagal" />')->assertSee('Gagal')->assertDontSee('Gagal terhubung');
        $this->blade('<x-feedback.status-pill-pos status="terhubung" outlet="Kaliurang" />')->assertSee('Terhubung · outlet Kaliurang');
    }

    public function test_sidebar_menandai_menu_aktif_sesuai_peran(): void
    {
        $this->get('/dashboard/pos/pemetaan'); // 404 tidak masalah: hanya mengisi request aktif

        $html = (string) $this->blade('<x-navigation.sidebar />');

        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>.*?Pengaturan POS Kasir/s', $html);
        $this->assertStringContainsString('name="_token"', $html);

        $this->blade('<x-navigation.sidebar role="super-admin" />')
            ->assertSee('Paket Langganan')
            ->assertDontSee('Pesanan');
    }

    public function test_top_bar_super_admin_tanpa_lonceng(): void
    {
        $this->blade('<x-navigation.top-bar role="super-admin" user-name="Admin Ordexa" />')
            ->assertDontSee('notification-panel', false)
            ->assertDontSee('Panel Super Admin');
    }

    public function test_dialog_konfirmasi_mengirim_form_dengan_csrf_dan_method(): void
    {
        $this->blade('<x-overlay.confirm-dialog name="hapus" title="Hapus?" confirm-label="Hapus Menu" action="/x" method="delete" variant="danger" />')
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('type="submit"', false);
    }

    public function test_grafik_aman_saat_semua_nilai_nol(): void
    {
        $this->blade('<x-data.bar-chart label="Pendapatan" :items="$items" />', [
            'items' => [['label' => 'Sen', 'value' => 0]],
        ])->assertSee('100 rb')->assertSee('Sen Rp0');
    }

    private function pagination(int $total, int $page, array $query = []): TestView
    {
        $paginator = (new LengthAwarePaginator(range(1, 5), $total, 5, $page, ['path' => '/pesanan']))->appends($query);

        return $this->blade('<x-navigation.pagination :paginator="$paginator" label="pesanan" />', compact('paginator'));
    }

    private function flashOldInput(array $input): void
    {
        $session = $this->app['session.store'];
        $session->flashInput($input);
        $this->app['request']->setLaravelSession($session);
    }

    // Keterangan perbandingan KPI: ikon tren hijau (naik) atau merah (turun) plus angka; sisa teks abu-abu.
    public function test_kpi_memakai_ikon_tren_untuk_naik_dan_turun(): void
    {
        $naik = $this->blade('<x-data.kpi label="A" value="1" meta="Naik 10% dari kemarin" trend="naik" />');
        $naik->assertSee('text-success-strong', false)->assertSee('10%')->assertSee('dari kemarin')->assertSee('<svg', false);
        $naik->assertDontSee('Naik 10%');

        $turun = $this->blade('<x-data.kpi label="A" value="1" meta="Turun 5% dari kemarin" trend="turun" />');
        $turun->assertSee('text-error-strong', false)->assertSee('5%');

        $this->blade('<x-data.kpi label="A" value="1" meta="Sama dengan kemarin" />')
            ->assertSee('Sama dengan kemarin')->assertDontSee('text-success-strong', false)->assertDontSee('<svg', false);
    }
}
