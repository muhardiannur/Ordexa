<?php

namespace Tests\Feature\Backend;

use App\Enums\PlanStatus;
use App\Models\SubscriptionPlan;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Backend 1.5: P-01 Landing memakai paket dari database. */
class LandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_tanpa_paket_menampilkan_keadaan_kosong(): void
    {
        $this->get('/')->assertOk()->assertSee('Paket belum tersedia')->assertDontSee('Rp149.000');
    }

    public function test_paket_aktif_tampil_urut_harga_dengan_fitur_dari_database(): void
    {
        $this->seed(PlanSeeder::class);

        $this->get('/')
            ->assertSeeInOrder(['Coba Gratis 14 Hari', 'Nikmati fitur paket Basic tanpa bayar', 'Rp99.000', 'Rp149.000', 'Rp299.000'])
            ->assertSee('Menu tanpa batas')
            ->assertSee('Rekomendasi')
            ->assertSee('Untuk kedai kecil yang mulai menerima pesanan lewat QR.');
    }

    public function test_paket_nonaktif_disembunyikan_dan_perubahan_harga_langsung_terlihat(): void
    {
        $this->seed(PlanSeeder::class);
        SubscriptionPlan::query()->where('nama_paket', 'Pro')->update(['status_paket' => PlanStatus::Nonaktif]);
        SubscriptionPlan::query()->where('nama_paket', 'Starter')->update(['harga' => 111000]);

        $this->get('/')->assertSee('Rp111.000')->assertDontSee('Rp299.000')->assertDontSee('Pilih Pro');
    }

    public function test_nama_paket_dari_database_di_escape(): void
    {
        SubscriptionPlan::factory()->create(['nama_paket' => '<script>x</script>']);

        $this->get('/')->assertDontSee('<script>x</script>', false);
    }
}
