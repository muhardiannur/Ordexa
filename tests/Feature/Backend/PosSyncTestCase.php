<?php

namespace Tests\Feature\Backend;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Models\Scopes\TenantScope;
use App\Models\SyncLog;
use App\Support\TenantContext;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Dasar test Sprint 4.1 dan 4.2: pesanan Customer yang benar-benar diteruskan ke Pawoon tiruan.
 * Antrean sync, jadi job jalan saat itu juga; balasan Pawoon bisa diganti per path lewat pawoon().
 */
abstract class PosSyncTestCase extends CustomerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Struk email ikut jalan saat pesanan lunas.
        Mail::fake();
    }

    protected function tahanKirimPos(): bool
    {
        return false;
    }

    // Semua permintaan ke path Pawoon, urut kirim.
    /** @return list<Request> */
    protected function permintaan(string $metode, string $path): array
    {
        return Http::recorded(fn (Request $r): bool => $r->method() === $metode && parse_url($r->url(), PHP_URL_PATH) === $path)
            ->map(fn (array $pasang): Request => $pasang[0])->values()->all();
    }

    // Isi "data" dari permintaan POST /orders ke-$ke.
    /** @return array<string, mixed> */
    protected function kiriman(int $ke = 0): array
    {
        return $this->permintaan('POST', '/orders')[$ke]->data()['data'];
    }

    // Pesanan terakhir dibaca ulang dari database.
    protected function segar(?Order $pesanan = null): Order
    {
        return Order::query()->withoutGlobalScope(TenantScope::class)->findOrFail(($pesanan ?? $this->pesananTerakhir())->getKey());
    }

    // Catatan sinkronisasi pesanan, urut dibuat.
    /** @return list<array{aksi: string, status: string, percobaan: int, pesan: ?string}> */
    protected function catatan(Order $pesanan): array
    {
        return app(TenantContext::class)->run($pesanan->id_tenant, fn () => SyncLog::query()->where('id_pesanan', $pesanan->getKey())->orderBy('id_log')->get()
            ->map(fn (SyncLog $l): array => ['aksi' => $l->jenis_aksi->value, 'status' => $l->status->value, 'percobaan' => $l->jumlah_percobaan, 'pesan' => $l->pesan_galat])->all());
    }

    // Pesanan QRIS yang dilunasi lewat webhook, sampai job pengiriman jalan.
    protected function pesanQrisLunas(): Order
    {
        $this->pesan('qris');
        $this->notifikasi($this->terakhir())->assertOk();

        return $this->segar();
    }

    // Respons Pawoon dengan status HTTP tertentu.
    protected function pawoonGagal(int $status): void
    {
        $this->pawoon('/orders', fn () => Http::response(['message' => 'galat uji'], $status));
    }

    // Isi daftar transaksi dan pembayaran di POS tiruan.
    /**
     * @param  list<array<string, mixed>>  $transaksi
     * @param  list<array<string, mixed>>  $pembayaran
     */
    protected function posBerisi(array $transaksi, array $pembayaran = []): void
    {
        $this->pawoon('/transactions', fn (Request $r) => Http::response($this->halaman($transaksi, $r)));

        // Pembayaran dilayani per transaksi lewat path yang berbeda-beda, jadi disiapkan untuk tiap id.
        foreach ($transaksi as $t) {
            $this->pawoon('/transactions/'.$t['id'].'/payments', fn (Request $r) => Http::response($this->halaman($pembayaran, $r)));
        }
    }

    // Potong daftar sesuai page dan per_page, seperti Pawoon.
    /**
     * @param  list<array<string, mixed>>  $isi
     * @return array<string, mixed>
     */
    private function halaman(array $isi, Request $r): array
    {
        parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);
        $page = max(1, (int) ($q['page'] ?? 1));
        $per = max(1, (int) ($q['per_page'] ?? 25));
        $potong = array_slice($isi, ($page - 1) * $per, $per);

        return ['data' => $potong, 'meta' => ['count' => count($potong), 'total' => count($isi), 'page' => $page, 'per_page' => $per]];
    }

    // Satu transaksi POS untuk pesanan ini.
    /** @return array<string, mixed> */
    protected function transaksi(Order $pesanan, array $ubah = []): array
    {
        return $ubah + [
            'id' => $pesanan->id_pesanan_pos,
            'receipt_code' => $pesanan->kode_pesanan,
            'void_id' => null,
            'online_order_status' => null,
            'deleted_at' => null,
        ];
    }

    // Satu baris pembayaran kasir.
    /** @return array<string, mixed> */
    protected function barisBayar(array $ubah = []): array
    {
        return $ubah + ['id' => 1, 'method' => 'cash', 'amount' => 20000, 'timestamp' => now()->toIso8601String(), 'deleted_at' => null];
    }

    protected function integrasi(): PosIntegration
    {
        return app(TenantContext::class)->run($this->toko->id_tenant, fn () => PosIntegration::query()->firstOrFail());
    }

    // Buat pesanan langsung di database dengan item dan opsi tertentu, tanpa lewat alur Customer.
    /** @param  list<array<string, mixed>>  $opsi */
    protected function pesananLangsung(array $opsi, int $hargaSatuan, int $jumlah = 2): Order
    {
        return app(TenantContext::class)->run($this->toko->id_tenant, function () use ($opsi, $hargaSatuan, $jumlah): Order {
            $pesanan = Order::query()->create([
                'id_meja' => $this->meja->id_meja, 'nomor_meja' => 'Meja 01', 'kode_pesanan' => 'ODX-'.random_int(1000, 9999),
                'status_pesanan' => 'pesanan_diterima', 'status_struk' => 'menunggu', 'email_customer' => 'tamu@contoh.test',
                'total_harga' => $hargaSatuan * $jumlah, 'catatan' => 'jangan pedas', 'waktu_dibuat' => now(),
            ]);
            $pesanan->item()->create([
                'id_menu' => $this->kopi->id_menu, 'nama_menu' => 'Kopi Susu', 'jumlah' => $jumlah, 'harga_satuan' => $hargaSatuan,
                'opsi_terpilih' => $opsi, 'catatan_item' => 'es sedikit',
            ]);
            Payment::query()->create([
                'id_pesanan_atau_langganan' => $pesanan->getKey(), 'jenis_pembayaran' => 'pesanan', 'metode' => 'qris',
                'status_pembayaran' => 'dibayar', 'jumlah' => $pesanan->total_harga, 'waktu_bayar' => now(),
            ]);

            return $pesanan;
        });
    }
}
