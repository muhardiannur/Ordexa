<?php

namespace Tests\Feature\Backend;

use App\Models\Menu;
use App\Models\PosIntegration;
use App\Models\Table;
use App\Models\User;
use App\Services\Pawoon\PawoonFake;
use App\Support\JamOperasional;

/** P-06 Setup Awal dan alur Sprint 2 dari Owner baru sampai QR meja siap diunduh. */
class Sprint2FlowTest extends Sprint2TestCase
{
    private function profil(): array
    {
        $jam = array_fill_keys(array_keys(JamOperasional::HARI), ['mulai' => '', 'selesai' => '']);
        $jam['senin'] = ['buka' => '1', 'mulai' => '08.00', 'selesai' => '22.00'];

        return ['nama_usaha' => 'Kedai Rimbun', 'alamat' => 'Jalan Kaliurang 12', 'jam' => $jam];
    }

    // Banner setup halaman, bila ada.
    private function setup2($balasan): ?array
    {
        return collect($this->banners($balasan))->firstWhere('jenis', 'setup');
    }

    public function test_owner_baru_menuntaskan_lima_langkah(): void
    {
        $owner = $this->owner(pos: false);
        $halaman = [];

        $awal = $this->get('/dashboard')->assertOk()->assertViewIs('owner.onboarding')->assertViewHas('jumlahSelesai', 0)->assertSee('0 dari 5 langkah selesai');
        $this->assertSame(route('profile.edit', ['setup' => 1]), $awal->viewData('langkah')[0]['url']);

        // 1. Profil.
        $this->assertSame('progress', $this->setup2($this->get('/dashboard/profil?setup=1'))['stage']);
        $this->put('/dashboard/profil?setup=1', $this->profil())->assertRedirect('/dashboard/profil?setup=1');
        $selesai = $this->setup2($halaman[] = $this->get('/dashboard/profil?setup=1'));
        $this->assertSame(['done', 2], [$selesai['stage'], $selesai['nextStep']]);
        // Dari menu samping (tanpa ?setup) header tetap tampil, lengkap dengan lima langkahnya.
        $samping = $this->setup2($this->get('/dashboard/profil')->assertSeeInOrder(['aria-label="Langkah setup"', 'Profil Usaha', 'POS Kasir', 'Pemetaan', 'Meja &amp; QR', '<h1'], false));
        $this->assertSame(['done', 1], [$samping['stage'], $samping['step']]);
        $this->assertSame([true, false, false, false, false], array_values(array_column($samping['steps'], 'selesai')));

        // 2. POS.
        $this->post('/dashboard/pos/kredensial?setup=2', ['application_id' => self::APP_ID, 'secret_key' => self::SECRET])
            ->assertRedirect('/dashboard/pos?langkah=outlet&setup=2');
        $halaman[] = $this->get('/dashboard/pos?langkah=outlet&setup=2')->assertOk();
        $this->post('/dashboard/pos/pengaturan?setup=2', $this->isianPengaturan())->assertRedirect('/dashboard/pos?setup=2');
        $this->assertSame(3, $this->setup2($halaman[] = $this->get('/dashboard/pos?setup=2'))['nextStep']);
        // Banner "terhubung" disembunyikan supaya hanya ada satu ajakan selama onboarding.
        $this->assertSame(['setup'], collect($this->banners(end($halaman)))->filter()->pluck('jenis')->all());

        // 3 dan 4. Impor sekaligus memetakan.
        $halaman[] = $this->getJson('/dashboard/menu/impor/produk')->assertOk();
        $this->post('/dashboard/menu/impor?setup=3', ['produk' => ['prd-001', 'prd-002']])->assertRedirect('/dashboard/menu?setup=3');
        $impor = $this->setup2($halaman[] = $this->get('/dashboard/menu?setup=3'));
        // Banner setup berada di atas judul halaman.
        end($halaman)->assertSeeInOrder(['Langkah 3 dan 4 selesai', '<h1'], false);
        $this->assertSame(['done-import', 5], [$impor['stage'], $impor['nextStep']]);
        $halaman[] = $this->get('/dashboard/pos/pemetaan?setup=4')->assertOk();
        $halaman[] = $this->get('/dashboard/menu/'.$this->cariMenu($owner, 'Cafe Latte')->id_menu.'/ubah')->assertOk();
        $this->assertNull($this->tenant($owner)->setup_selesai_pada);
        $this->get('/dashboard')->assertViewHas('jumlahSelesai', 4)->assertViewHas('persen', 80);

        // 5. Meja.
        $this->post('/dashboard/meja?setup=5', ['jumlah' => 3])->assertRedirect('/dashboard/meja?setup=5');
        $akhir = $this->setup2($halaman[] = $this->get('/dashboard/meja?setup=5'));
        $this->assertSame('all-done', $akhir['stage']);
        $this->assertSame(route('dashboard', ['panduan' => 1]), $akhir['guideHref']);
        $this->assertNotNull($this->tenant($owner)->setup_selesai_pada);

        $meja = $this->sebagai($owner, fn () => Table::query()->firstOrFail());
        $this->get("/dashboard/meja/{$meja->id_meja}/qr")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/dashboard/meja/cetak')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Sesudah tuntas, banner hilang dan /dashboard bukan lagi panduan.
        $this->assertNull($this->setup2($this->get('/dashboard/meja?setup=5')));
        // Sesudah setup tuntas /dashboard menjadi T-01.
        $this->get('/dashboard')->assertOk()->assertViewIs('owner.dashboard');
        $halaman[] = $this->get('/dashboard?panduan=1')->assertViewIs('owner.onboarding')->assertViewHas('jumlahSelesai', 5)->assertSee('Semua langkah selesai');

        // Setup tetap dianggap tuntas walau datanya dihapus kemudian.
        $this->sebagai($owner, fn () => Menu::query()->get()->each->delete());
        $this->get('/dashboard')->assertViewIs('owner.dashboard');

        // Tidak satu pun halaman memuat kredensial atau token, begitu juga sesi.
        $halaman[] = $this->get('/dashboard/pos');

        foreach ($halaman as $balasan) {
            $this->assertTanpaRahasia($balasan->getContent());
        }

        $this->assertTanpaRahasia(serialize(session()->all()));
        $integrasi = $this->sebagai($owner, fn () => PosIntegration::query()->firstOrFail());
        $this->assertTanpaRahasia($integrasi->toJson());
        $this->assertStringNotContainsString('terenkripsi', $integrasi->toJson());
    }

    public function test_banner_setup_mengabaikan_parameter_asing(): void
    {
        $this->owner(pos: false);

        // Parameter yang bukan milik halaman tidak mengganti nomor langkahnya.
        foreach (['setup=9', 'setup=abc', 'setup[]=1', 'setup=5'] as $isi) {
            $this->assertSame(1, $this->setup2($this->get("/dashboard/profil?{$isi}")->assertOk())['step'], $isi);
        }
    }

    public function test_header_setup_ada_di_semua_halaman_langkah_dan_tidak_di_langganan(): void
    {
        $this->owner(pos: false);

        foreach (['/dashboard/profil' => 1, '/dashboard/pos' => 2, '/dashboard/menu' => 3, '/dashboard/menu/baru' => 3, '/dashboard/pos/pemetaan' => 4, '/dashboard/meja' => 5] as $url => $langkah) {
            $this->assertSame($langkah, $this->setup2($this->get($url)->assertOk())['step'], $url);
        }

        $this->get('/dashboard/langganan')->assertOk()->assertDontSee('aria-label="Langkah setup"', false);
    }

    public function test_halaman_sprint_2_hanya_untuk_owner(): void
    {
        $alamat = ['/dashboard', '/dashboard/menu', '/dashboard/menu/baru', '/dashboard/pos/pemetaan', '/dashboard/meja', '/dashboard/meja/cetak'];

        foreach ($alamat as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }

        $admin = User::factory()->superAdmin()->create();

        foreach ($alamat as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
    }

    public function test_status_setup_tidak_terpengaruh_data_tenant_lain(): void
    {
        $this->owner(email: 'lain@contoh.test');
        $this->post('/dashboard/meja', ['jumlah' => 2]);
        $this->getJson('/dashboard/menu/impor/produk');
        $this->post('/dashboard/menu/impor', ['produk' => [PawoonFake::fixture('products')['data'][0]['id']]])->assertSessionHasNoErrors();

        $this->owner(pos: false);
        $this->get('/dashboard')->assertOk()->assertViewHas('jumlahSelesai', 0);
    }
}
