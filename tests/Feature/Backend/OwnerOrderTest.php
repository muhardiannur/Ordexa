<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PosSyncStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

/** Sprint 3.7: data pesanan T-02 (termasuk filter tanggal bekas T-10) dan T-03. */
class OwnerOrderTest extends CustomerTestCase
{
    private int $nomor = 0;

    private function buat(OrderStatus $status, ?PosSyncStatus $pos = null, array $ubah = [], ?User $owner = null): Order
    {
        $owner ??= $this->pemilik;
        $kode = sprintf('ODX-%04d', ++$this->nomor);

        return $this->sebagai($owner, function () use ($status, $pos, $ubah, $kode): Order {
            $pesanan = Order::query()->create($ubah + [
                'nomor_meja' => 'Meja 01', 'kode_pesanan' => $kode, 'status_pesanan' => $status, 'status_sinkron_pos' => $pos,
                'email_customer' => 'tamu@contoh.test', 'total_harga' => 20000, 'waktu_dibuat' => now()->subHour()->addMinutes($this->nomor),
            ]);
            $pesanan->item()->create(['nama_menu' => 'Kopi Susu', 'jumlah' => 1, 'harga_satuan' => 20000]);

            if (in_array($status, [OrderStatus::PesananDiterima, OrderStatus::Selesai], true)) {
                Payment::query()->create([
                    'id_pesanan_atau_langganan' => $pesanan->id_pesanan, 'jenis_pembayaran' => PaymentType::Pesanan,
                    'metode' => PaymentMethod::Qris, 'status_pembayaran' => PaymentStatus::Dibayar, 'jumlah' => 20000, 'waktu_bayar' => now(),
                ]);
            }

            return $pesanan;
        });
    }

    private function sebagaiOwner(?User $owner = null): void
    {
        $this->app['auth']->forgetGuards();
        $this->actingAs(($owner ?? $this->pemilik)->fresh());
    }

    private function kode(string $url = '/dashboard/pesanan'): array
    {
        return collect($this->get($url)->assertOk()->viewData('pesanan')->items())->pluck('kode_pesanan')->all();
    }

    public function test_hanya_pesanan_lunas_dan_tunai_gagal_hanya_di_tab_gagal(): void
    {
        $this->buat(OrderStatus::PesananDiterima, PosSyncStatus::Berhasil);
        $this->buat(OrderStatus::Selesai, PosSyncStatus::Berhasil);
        $this->buat(OrderStatus::PesananDiterima, PosSyncStatus::Gagal);
        $tunaiGagal = $this->buat(OrderStatus::MenungguPembayaranTunai, PosSyncStatus::Gagal);
        $menunggu = $this->buat(OrderStatus::MenungguPembayaranTunai, PosSyncStatus::Berhasil);
        $belum = $this->buat(OrderStatus::MenungguPembayaran);
        $batal = $this->buat(OrderStatus::Dibatalkan, PosSyncStatus::Gagal);
        $this->sebagaiOwner();

        $halaman = $this->get('/dashboard/pesanan')->assertOk();
        $this->assertSame([3, 2, 2, 1], array_values(array_map(fn (array $t): int => $t['jumlah'], $halaman->viewData('tabs'))));
        $this->assertSame(['ODX-0003', 'ODX-0002', 'ODX-0001'], $this->kode());
        $this->assertSame(['ODX-0003', 'ODX-0001'], $this->kode('/dashboard/pesanan?tab=aktif'));
        $this->assertSame(['ODX-0002'], $this->kode('/dashboard/pesanan?tab=selesai'));
        $this->assertSame(['ODX-0004', 'ODX-0003'], $this->kode('/dashboard/pesanan?tab=gagal'));
        // Pesanan tunai yang gagal terkirim ditandai belum lunas (tampilannya menyusul di Sprint 4).
        $baris = collect($this->get('/dashboard/pesanan?tab=gagal')->viewData('pesanan')->items())->firstWhere('id_pesanan', $tunaiGagal->id_pesanan);
        $this->assertFalse($baris['lunas']);

        $this->assertFalse($this->get('/dashboard/pesanan/'.$tunaiGagal->id_pesanan)->assertOk()->viewData('detail')['lunas']);
        foreach ([$menunggu, $belum, $batal] as $tersembunyi) {
            $this->get('/dashboard/pesanan/'.$tersembunyi->id_pesanan)->assertNotFound();
        }
    }

    public function test_pencarian_filter_dan_halaman(): void
    {
        foreach (range(1, 9) as $i) {
            $this->buat(OrderStatus::PesananDiterima, $i === 2 ? PosSyncStatus::Gagal : PosSyncStatus::Berhasil, $i === 3 ? ['nomor_meja' => 'Meja 07'] : []);
        }
        $this->sebagaiOwner();

        $this->assertCount(7, $this->kode());
        $this->assertSame(['ODX-0002', 'ODX-0001'], $this->kode('/dashboard/pesanan?page=2'));
        $this->get('/dashboard/pesanan?page=9')->assertRedirect();
        // Dicari dari seluruh data, bukan hanya halaman yang tampil.
        $this->assertSame(['ODX-0001'], $this->kode('/dashboard/pesanan?q=odx-0001'));
        $this->assertSame(['ODX-0003'], $this->kode('/dashboard/pesanan?meja=Meja+07'));
        $this->assertSame(['ODX-0002'], $this->kode('/dashboard/pesanan?pos=gagal'));
        $this->assertSame([], $this->kode('/dashboard/pesanan?q=%25'));
        $this->assertSame([], $this->kode('/dashboard/pesanan?dari=2000-01-01&sampai=2000-01-02'));
        $this->assertCount(7, $this->kode('/dashboard/pesanan?dari='.today()->subDay()->format('Y-m-d').'&sampai='.today()->format('Y-m-d')));
        // Rentang terbalik ditukar otomatis, bukan menghasilkan daftar kosong.
        $this->assertCount(7, $this->kode('/dashboard/pesanan?dari='.today()->format('Y-m-d').'&sampai='.today()->subDay()->format('Y-m-d')));
    }

    public function test_penanda_pesanan_baru(): void
    {
        $this->travelTo(now()->subMinutes(30));
        $this->buat(OrderStatus::PesananDiterima);
        $this->travelBack();
        $this->travel(-20)->minutes();
        $this->sebagaiOwner();
        $baru = fn (string $url = '/dashboard/pesanan'): array => collect($this->get($url)->viewData('pesanan')->items())
            ->where('baru', true)->pluck('kode_pesanan')->values()->all();

        // Kunjungan pertama belum punya patokan.
        $this->assertSame([], $baru());
        $this->travelBack();
        $this->travel(-10)->minutes();
        $masuk = $this->buat(OrderStatus::PesananDiterima);
        $this->travelBack();

        $this->assertSame([$masuk->kode_pesanan], $baru());
        // Pindah tab tidak menghapus penanda; membuka detail menghapus penanda baris itu.
        $this->assertSame([$masuk->kode_pesanan], $baru('/dashboard/pesanan?tab=aktif'));
        $this->get('/dashboard/pesanan/'.$masuk->id_pesanan)->assertOk();
        $this->assertSame([], $baru('/dashboard/pesanan?tab=aktif'));
        $this->travel(1)->minutes();
        $this->assertSame([], $baru());
        $this->assertNotNull($this->pemilik->fresh()->terakhir_buka_pesanan);
    }

    public function test_isolasi_tenant_dan_tidak_ada_aksi_ubah(): void
    {
        $milik = $this->buat(OrderStatus::PesananDiterima);
        [$lain] = $this->bukaToko('sari@contoh.test', 'mejadua');
        $this->sebagaiOwner($lain);

        $this->assertSame([], $this->kode());
        $this->get('/dashboard/pesanan/'.$milik->id_pesanan)->assertNotFound();

        $this->sebagaiOwner();
        foreach (['post', 'put', 'patch', 'delete'] as $metode) {
            $this->{$metode}('/dashboard/pesanan/'.$milik->id_pesanan)->assertStatus(405);
        }
    }
}
