<?php

namespace App\Services\Pawoon;

use App\Models\Menu;
use App\Models\Order;
use App\Models\PosIntegration;
use Illuminate\Support\Collection;

/**
 * Kirim pesanan Customer ke POS Pawoon (POST /orders, Submit Order). Butuh tenant aktif.
 * Tidak mengubah data Ordexa; hasilnya (id transaksi POS) disimpan oleh pemanggil.
 */
class PawoonOrderService
{
    // Kode untuk pesanan yang tidak bisa disusun jadi permintaan; tidak ada gunanya diulang.
    public const TIDAK_VALID = 422;

    // Batas panjang catatan supaya tidak ditolak POS karena terlalu panjang.
    private const MAKS_CATATAN = 500;

    // Klien Pawoon, pengurus token, dan pembaca Opsi Tambahan produk.
    public function __construct(
        private readonly PawoonClient $client,
        private readonly PawoonAuthService $auth,
        private readonly PawoonProductService $produk,
    ) {}

    /**
     * Kirim satu pesanan dan kembalikan id transaksi di POS (data.id).
     * $qris true: pembayaran QRIS ikut dikirim sebagai metode bayar kustom tenant dan pesanan
     * langsung terkonfirmasi. false: pesanan tunai masuk ke aplikasi Pawoon menunggu Accept kasir (bayar di kasir).
     * TBD: KT-49, perilaku auto dan manual belum diuji dengan akun Pawoon.
     *
     * @throws PawoonException
     */
    public function kirim(PosIntegration $integrasi, Order $pesanan, bool $qris): string
    {
        $isi = $this->susun($integrasi, $pesanan, $qris);

        $balasan = $this->auth->denganToken(
            $integrasi,
            fn (string $token) => $this->client->send('POST', '/orders', ['data' => $isi], $token)->json(),
        );

        $id = $balasan['data']['id'] ?? null;

        if (! is_string($id) || $id === '') {
            // Tanpa id, pesanan tidak bisa ditautkan ke POS; pengiriman berikutnya mencari dulu lewat kode pesanan.
            throw new PawoonException('Balasan Pawoon untuk pesanan tidak berisi id transaksi.', 502);
        }

        return $id;
    }

    /**
     * Isi permintaan Submit Order. Jumlah semua item sama dengan total pesanan, jadi blok payment
     * QRIS memakai total pesanan. Pajak dan service outlet tidak dikirim. TBD: sinkron-pos 8.
     *
     * @return array<string, mixed>
     *
     * @throws PawoonException
     */
    public function susun(PosIntegration $integrasi, Order $pesanan, bool $qris): array
    {
        if (! $integrasi->pengaturanLengkap()) {
            throw new PawoonException('Pengaturan POS belum lengkap (outlet, tipe penjualan, atau metode bayar QRIS).', self::TIDAK_VALID);
        }

        $isi = [
            'receipt_code' => $pesanan->kode_pesanan,
            'outlet_id' => $integrasi->id_outlet_pos,
            'order_time' => $pesanan->waktu_dibuat->toIso8601String(),
            'company_sales_type_id' => $integrasi->id_tipe_penjualan_pos,
            // Nomor meja ikut di nama dan catatan supaya terbaca kasir.
            'customer_name' => $pesanan->nomor_meja,
            'notes' => $this->catatan([$pesanan->nomor_meja, filled($pesanan->catatan) ? "Catatan: {$pesanan->catatan}" : null], ' | '),
            'items' => $this->item($integrasi, $pesanan),
            'feature_flags' => ['order_accepted_type' => 'manual'],
        ];

        // Pawoon mewajibkan blok payment (tanpa itu permintaan tidak dibalas). QRIS memakai metode kustom
        // tenant, tunai memakai cash. Keduanya diterima manual supaya kasir bisa menyelesaikannya di POS (KT-49).
        $isi['payment'] = $qris
            ? [
                'amount' => (int) $pesanan->total_harga,
                'method' => 'others',
                'company_payment_method_id' => $integrasi->id_metode_bayar_qris_pos,
            ]
            : ['amount' => (int) $pesanan->total_harga, 'method' => 'cash'];

        return $isi;
    }

    // Item pesanan dalam bentuk Submit Order.
    /**
     * @return list<array<string, mixed>>
     *
     * @throws PawoonException
     */
    private function item(PosIntegration $integrasi, Order $pesanan): array
    {
        $menu = Menu::query()->with('pemetaan')
            ->whereKey($pesanan->item->pluck('id_menu')->filter()->all())->get()->keyBy('id_menu');
        // Opsi Tambahan yang masih sah per produk, dibaca dari Pawoon sekali saja.
        $opsiSah = [];
        $hasil = [];

        foreach ($pesanan->item as $item) {
            $pemetaan = $menu->get($item->id_menu)?->pemetaan;

            if ($pemetaan === null) {
                throw new PawoonException("Menu \"{$item->nama_menu}\" tidak terhubung ke produk POS lagi.", self::TIDAK_VALID);
            }

            $opsi = collect($item->opsi_terpilih ?? []);
            // Varian yang dipilih adalah produk tersendiri di POS; induknya hanya pembungkus.
            $idProduk = (string) ($opsi->first(fn (array $o): bool => filled($o['id_produk_pos'] ?? null))['id_produk_pos'] ?? $pemetaan->id_produk_pos);

            [$modifier, $lain] = $this->pisahOpsi($integrasi, $opsi, (string) $pemetaan->id_produk_pos, $opsiSah);

            $baris = [
                'product_id' => $idProduk,
                'qty' => (int) $item->jumlah,
                // Harga satuan dikurangi opsi yang dikirim terpisah; sisanya (opsi Ordexa, selisih varian) tetap di harga item.
                'price' => (int) $item->harga_satuan - (int) $modifier->sum('price'),
                'notes' => $this->catatan([
                    $lain->pluck('nama_opsi')->implode(', ') ?: null,
                    filled($item->catatan_item) ? "Catatan: {$item->catatan_item}" : null,
                ], ' | '),
            ];

            if ($modifier->isNotEmpty()) {
                $baris['modifiers'] = $modifier->values()->all();
            }

            $hasil[] = $baris;
        }

        return $hasil;
    }

    /**
     * Opsi asal Pawoon yang masih milik produknya dikirim sebagai modifier; selebihnya (opsi buatan
     * Ordexa, varian, opsi yang sudah tidak ada di Pawoon) ikut di catatan dan harga item.
     * Jumlah modifier 1 per porsi: POS mengalikannya dengan jumlah item.
     *
     * @param  Collection<int, array<string, mixed>>  $opsi
     * @param  array<string, list<string>>  $opsiSah
     * @return array{0: Collection<int, array<string, mixed>>, 1: Collection<int, array<string, mixed>>}
     */
    private function pisahOpsi(PosIntegration $integrasi, Collection $opsi, string $idProdukInduk, array &$opsiSah): array
    {
        $modifier = collect();
        $lain = collect();

        foreach ($opsi as $o) {
            $idOpsi = $o['id_opsi_pos'] ?? null;

            if (filled($idOpsi) && blank($o['id_produk_pos'] ?? null)) {
                $opsiSah[$idProdukInduk] ??= collect($this->produk->grupOpsi($integrasi, $idProdukInduk))
                    ->flatMap(fn (array $grup): array => array_column($grup['opsi'], 'id'))->all();

                if (in_array((string) $idOpsi, $opsiSah[$idProdukInduk], true)) {
                    $modifier->push(['modifier_id' => (string) $idOpsi, 'price' => (int) $o['tambahan_harga'], 'qty' => 1, 'nama_opsi' => $o['nama_opsi']]);

                    continue;
                }
            }

            // Pilihan varian sudah jadi produknya sendiri, jadi tidak perlu diulang di catatan.
            if (blank($o['id_produk_pos'] ?? null)) {
                $lain->push($o);
            }
        }

        // nama_opsi hanya bantu hitung di sini; tidak dikirim ke POS.
        return [$modifier->map(fn (array $m): array => array_diff_key($m, ['nama_opsi' => true])), $lain];
    }

    // Gabung bagian yang terisi, dan potong sesuai batas.
    /** @param  list<?string>  $bagian */
    private function catatan(array $bagian, string $pemisah): string
    {
        return mb_substr(implode($pemisah, array_filter($bagian, fn (?string $b): bool => filled($b))), 0, self::MAKS_CATATAN);
    }
}
