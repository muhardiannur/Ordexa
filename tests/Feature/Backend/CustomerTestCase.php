<?php

namespace Tests\Feature\Backend;

use App\Jobs\SendOrderToPos;
use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Models\Order;
use App\Models\PosProduct;
use App\Models\Scopes\TenantScope;
use App\Models\Table;
use App\Models\Tenant;
use App\Models\User;
use App\Support\JamOperasional;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

/** Dasar test Customer: toko yang buka 24 jam dengan satu meja dan satu menu terpetakan. */
abstract class CustomerTestCase extends Sprint2TestCase
{
    protected User $pemilik;

    protected Tenant $toko;

    protected Table $meja;

    protected Menu $kopi;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengiriman ke POS ditahan supaya tes Customer tidak ikut berubah; PosSyncTestCase mengirim sungguhan.
        if ($this->tahanKirimPos()) {
            Queue::fake(SendOrderToPos::class);
        }

        [$this->pemilik, $this->toko, $this->meja] = $this->bukaToko('dimas@contoh.test', 'mejasatu');
        $this->kopi = $this->menuTerpetakan($this->pemilik, 'Kopi Susu', 20000);
        $this->perangkatBaru();
    }

    // Tes yang menguji pengiriman ke POS mengganti ini menjadi false.
    protected function tahanKirimPos(): bool
    {
        return true;
    }

    // Owner aktif dengan jam buka penuh dan satu meja.
    /** @return array{0: User, 1: Tenant, 2: Table} */
    protected function bukaToko(string $email, string $kodeMeja): array
    {
        $owner = $this->owner('Basic', $email);
        $toko = $this->tenant($owner);
        $this->aturJam($toko, '00:00', '00:00');
        $meja = $this->sebagai($owner, fn () => Table::query()->create(['nomor_meja' => 'Meja 01', 'kode_qr' => $kodeMeja]));

        return [$owner, $toko, $meja];
    }

    // Jam yang sama untuk ketujuh hari.
    protected function aturJam(Tenant $toko, string $mulai, string $selesai, bool $buka = true): void
    {
        $toko->forceFill(['jam_operasional' => array_map(
            fn (): array => ['buka' => $buka, 'mulai' => $mulai, 'selesai' => $selesai],
            JamOperasional::HARI,
        )])->save();
    }

    // Menu yang sudah berpasangan dengan produk POS.
    protected function menuTerpetakan(User $owner, string $nama, int $harga): Menu
    {
        $menu = $this->menu($owner, $nama, ['harga' => $harga]);

        $this->sebagai($owner, function () use ($menu, $nama, $harga): void {
            $id = 'pos-'.$menu->id_menu;
            PosProduct::query()->create(['id_produk_pos' => $id, 'nama' => $nama, 'harga' => $harga]);
            MenuPosMapping::query()->create(['id_menu' => $menu->id_menu, 'id_produk_pos' => $id]);
        });

        return $menu;
    }

    // Pelanggan lain: sesi kosong dan tidak masuk sebagai Owner.
    protected function perangkatBaru(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    protected function url(string $sisa = ''): string
    {
        return '/'.$this->toko->slug.$sisa;
    }

    protected function pindai(): TestResponse
    {
        return $this->get($this->url('/meja/'.$this->meja->kode_qr));
    }

    protected function tambah(?Menu $menu = null, int $jumlah = 1, array $ubah = []): TestResponse
    {
        return $this->post($this->url('/keranjang'), $ubah + ['id_menu' => ($menu ?? $this->kopi)->id_menu, 'jumlah' => $jumlah]);
    }

    protected function bayar(string $metode = 'qris', array $ubah = []): TestResponse
    {
        return $this->post($this->url('/checkout'), $ubah + ['email' => 'tamu@contoh.test', 'metode' => $metode]);
    }

    // Pindai, isi keranjang, dan bayar; mengembalikan pesanan yang dibuat.
    protected function pesan(string $metode = 'qris'): Order
    {
        $this->pindai();
        $this->tambah();
        $this->bayar($metode)->assertSessionHasNoErrors();

        return $this->pesananTerakhir();
    }

    protected function pesananTerakhir(): Order
    {
        return Order::query()->withoutGlobalScope(TenantScope::class)->latest('id_pesanan')->firstOrFail();
    }

    protected function jumlahPesanan(): int
    {
        return Order::query()->withoutGlobalScope(TenantScope::class)->count();
    }
}
