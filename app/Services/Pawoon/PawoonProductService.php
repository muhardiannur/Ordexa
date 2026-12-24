<?php

namespace App\Services\Pawoon;

use App\Models\MenuPosMapping;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Services\Menu\HargaMenu;
use App\Services\Menu\KategoriMenu;
use App\Services\Menu\VarianMenu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/**
 * Cache produk Pawoon (produk_pos), dipakai bersama modal Impor Menu (T-05) dan pemetaan (T-14).
 * Butuh tenant aktif. Pembaruan tidak pernah menghapus baris atau pemetaan: produk yang tidak
 * dikirim Pawoon lagi hanya ditandai hilang_sejak. TBD: KT-22.
 */
class PawoonProductService
{
    // Klien Pawoon dan pengurus token.
    public function __construct(
        private readonly PawoonClient $client,
        private readonly PawoonAuthService $auth,
        private readonly VarianMenu $varian,
        private readonly HargaMenu $harga,
        private readonly KategoriMenu $kategori,
    ) {}

    // Ambil produk yang dijual di outlet tenant beserta nama kategorinya, lalu simpan ke cache.
    /**
     * @return array{total: int, baru: int, harga: list<string>} harga = menu yang harganya ikut berubah
     *
     * @throws PawoonException
     */
    public function sinkron(PosIntegration $integrasi): array
    {
        $outlet = $integrasi->id_outlet_pos ?? throw new LogicException('Outlet Pawoon belum dipilih.');

        [$produk, $kategori] = $this->auth->denganToken($integrasi, function (string $token) use ($outlet): array {
            // Tanpa filter is_sellable: produk yang stoknya habis bisa ikut ditandai tidak dijual oleh Pawoon, dan tidak boleh hilang dari cache.
            $produk = $this->client->semuaHalaman('/products', ['outlet_id' => $outlet], $token);

            return [
                $this->pecahVarian($produk, $outlet, $token),
                $this->client->semuaHalaman('/products/categories', [], $token),
            ];
        });

        $namaKategori = collect($kategori)->filter(fn (array $k): bool => filled($k['id'] ?? null))->pluck('name', 'id');

        $produk = collect($produk)->filter($this->dijual(...))->keyBy('id');

        // Daftar kosong lebih mungkin gangguan atau outlet salah daripada semua produk dihapus; menunya jangan ikut hilang dari pelanggan.
        if ($produk->isEmpty() && PosProduct::query()->tersedia()->exists()) {
            throw new PawoonException('Daftar produk dari Pawoon kosong.', PawoonException::DAFTAR_KOSONG);
        }

        // Disimpan sekaligus; gagal satu, cache lama tetap utuh.
        [$baru, $berubah] = DB::transaction(function () use ($produk, $namaKategori, $integrasi): array {
            // Baris integrasi dikunci supaya dua pembaruan bersamaan antre, tidak saling menabrak.
            PosIntegration::query()->lockForUpdate()->find($integrasi->getKey());
            $lama = PosProduct::query()->pluck('id_produk_pos')->flip();
            // Kategori sebelum pembaruan, untuk mendeteksi yang berubah di Pawoon.
            $kategoriLama = PosProduct::query()->pluck('nama_kategori', 'id_produk_pos');
            $baru = 0;

            // Penanda "baru" hanya berlaku untuk pembaruan terakhir.
            PosProduct::query()->where('produk_baru', true)->update(['produk_baru' => false]);

            foreach ($produk as $id => $p) {
                // Varian tidak diumumkan sendiri; yang tampil di daftar adalah induknya.
                $iniBaru = $lama->isNotEmpty() && ! $lama->has($id) && ! isset($p['id_induk']);
                $baru += (int) $iniBaru;

                $this->simpan((string) $id, $p, $namaKategori->get($p['product_category_id'] ?? ''), ['produk_baru' => $iniBaru]);
            }

            // Yang tidak dikirim lagi ditandai; pemetaannya disimpan tetapi dianggap putus.
            PosProduct::query()->tersedia()
                ->whereNotIn('id_produk_pos', $produk->keys()->map(fn ($id): string => (string) $id))
                ->update(['hilang_sejak' => now()]);

            $integrasi->update(['terakhir_sinkron' => now()]);

            // Produk yang diganti id-nya di Pawoon tidak membuat menu lepas, dan penggantinya bukan produk baru bagi Owner.
            $pengganti = $this->pindahkanPemetaan();
            PosProduct::query()->whereIn('id_produk_pos', $pengganti)->where('produk_baru', true)->update(['produk_baru' => false]);
            $baru = max(0, $baru - $pengganti->intersect($produk->keys()->map(fn ($id): string => (string) $id))->count());

            // Menu ikut pindah kategori bila kategori produknya berubah di Pawoon.
            $this->kategori->ikutiPos($this->kategoriBerubah($kategoriLama, $produk, $namaKategori));

            // Menu tidak lagi terhubung langsung ke varian; yang dipetakan induknya.
            MenuPosMapping::query()->whereIn('id_produk_pos', PosProduct::query()->whereNotNull('id_induk_pos')->select('id_produk_pos'))->delete();
            $this->varian->selaraskan();

            return [$baru, $this->harga->selaraskan()];
        });

        return ['total' => $produk->reject(fn (array $p): bool => isset($p['id_induk']))->count(), 'baru' => $baru, 'harga' => $berubah];
    }

    // Pawoon bisa memberi id baru (kadang beserta SKU baru) untuk produk yang diedit. Pasangan menu dari
    // produk yang hilang dipindahkan ke produk baru bila SKU-nya sama, atau bila SKU ikut berganti,
    // bila namanya sama. Kuncinya harus terisi dan tunggal di kedua sisi. TBD: KT-22.
    // Mengembalikan id produk pengganti yang menerima pasangan.
    /** @return Collection<int, string> */
    private function pindahkanPemetaan(): Collection
    {
        $pengganti = collect();

        $kunci = [
            fn (PosProduct $p): ?string => filled($p->sku) ? (string) $p->sku : null,
            fn (PosProduct $p): ?string => $this->kunciNama($p->nama),
        ];

        foreach ($kunci as $ambil) {
            $hilang = PosProduct::query()->utama()->whereNotNull('hilang_sejak')->whereHas('pemetaan')->get()
                ->filter(fn (PosProduct $p): bool => $ambil($p) !== null)->groupBy($ambil);
            $tersedia = PosProduct::query()->utama()->tersedia()->get()
                ->filter(fn (PosProduct $p): bool => $ambil($p) !== null)->groupBy($ambil);

            foreach ($hilang as $nilai => $daftar) {
                $calon = $tersedia->get($nilai, collect());

                // Kembar di salah satu sisi tidak bisa dipastikan, jadi dibiarkan putus untuk dipilih Owner.
                if ($daftar->count() !== 1 || $calon->count() !== 1 || $calon->first()->pemetaan()->exists()) {
                    continue;
                }

                MenuPosMapping::query()->where('id_produk_pos', $daftar->first()->id_produk_pos)
                    ->update(['id_produk_pos' => $calon->first()->id_produk_pos]);
                $pengganti->push($calon->first()->id_produk_pos);
            }
        }

        return $pengganti;
    }

    // Nama untuk dibandingkan: huruf kecil, tanda baca dan spasi berlebih diabaikan; kosong berarti tidak dipakai.
    private function kunciNama(?string $nama): ?string
    {
        $kunci = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string) $nama)));

        return $kunci === '' ? null : $kunci;
    }

    // Baca ulang satu produk beserta variannya saat dipilih di form; produk lain di cache tidak disentuh.
    /**
     * @return array{ada: bool, harga: list<string>} ada = false bila Pawoon tidak menjualnya lagi
     *
     * @throws PawoonException
     */
    public function segarkan(PosIntegration $integrasi, string $idProduk): array
    {
        $outlet = $integrasi->id_outlet_pos ?? throw new LogicException('Outlet Pawoon belum dipilih.');

        [$baris, $kategori] = $this->auth->denganToken($integrasi, function (string $token) use ($outlet, $idProduk): array {
            // Pawoon tidak punya alamat untuk satu produk, jadi dicari di daftar outlet.
            $produk = $this->client->semuaHalaman('/products', ['outlet_id' => $outlet], $token);
            $dicari = array_values(array_filter($produk, fn (array $p): bool => ($p['id'] ?? null) === $idProduk));

            // Daftar kategori hanya diambil bila nama kategori produk ini belum dikenal, supaya form tidak menunggu lama.
            $idKategori = $dicari[0]['product_category_id'] ?? null;
            $dikenal = $idKategori === null ? null : PosProduct::query()->where('id_kategori_pos', $idKategori)->whereNotNull('nama_kategori')->value('nama_kategori');

            return [
                $this->pecahVarian($dicari, $outlet, $token),
                $idKategori === null || $dikenal !== null
                    ? [['id' => $idKategori, 'name' => $dikenal]]
                    : $this->client->semuaHalaman('/products/categories', [], $token),
            ];
        });

        $namaKategori = collect($kategori)->filter(fn (array $k): bool => filled($k['id'] ?? null))->pluck('name', 'id');
        $baris = collect($baris)->filter($this->dijual(...))->keyBy('id');

        return DB::transaction(function () use ($integrasi, $idProduk, $baris, $namaKategori): array {
            PosIntegration::query()->lockForUpdate()->find($integrasi->getKey());
            $kategoriLama = PosProduct::query()->pluck('nama_kategori', 'id_produk_pos');

            foreach ($baris as $id => $p) {
                $this->simpan((string) $id, $p, $namaKategori->get($p['product_category_id'] ?? ''));
            }

            // Produk ini atau variannya yang tidak dikirim lagi ditandai, sama seperti pembaruan penuh.
            PosProduct::query()->tersedia()
                ->where(fn ($q) => $q->where('id_produk_pos', $idProduk)->orWhere('id_induk_pos', $idProduk))
                ->whereNotIn('id_produk_pos', $baris->keys()->map(fn ($id): string => (string) $id))
                ->update(['hilang_sejak' => now()]);

            $this->kategori->ikutiPos($this->kategoriBerubah($kategoriLama, $baris, $namaKategori));

            $menu = MenuPosMapping::query()->where('id_produk_pos', $idProduk)->pluck('id_menu')->map(fn ($id): int => (int) $id)->all();
            $this->varian->selaraskan($menu);

            return ['ada' => $baris->has($idProduk), 'harga' => $this->harga->selaraskan($menu)];
        });
    }

    // Produk yang sudah ada di cache dan kategorinya berbeda dari pembacaan sebelumnya. Kategori kosong dibaca null.
    /**
     * @param  Collection<string, ?string>  $lama  nama kategori sebelumnya per id produk
     * @param  Collection<string, array<string, mixed>>  $produk  produk dari Pawoon per id
     * @param  Collection<string, string>  $namaKategori  nama kategori per id kategori
     * @return array<string, array{0: ?string, 1: ?string}>
     */
    private function kategoriBerubah(Collection $lama, Collection $produk, Collection $namaKategori): array
    {
        $berubah = [];

        foreach ($produk as $id => $p) {
            $id = (string) $id;

            if (! $lama->has($id) || isset($p['id_induk'])) {
                continue;
            }

            $baru = $namaKategori->get($p['product_category_id'] ?? '') ?: null;

            if (mb_strtolower((string) $lama->get($id)) !== mb_strtolower((string) $baru)) {
                $berubah[$id] = [$lama->get($id), $baru];
            }
        }

        return $berubah;
    }

    // Satu baris cache produk dari data Pawoon.
    /**
     * @param  array<string, mixed>  $p
     * @param  array<string, mixed>  $tambahan  kolom yang hanya diatur pembaruan penuh
     */
    private function simpan(string $id, array $p, ?string $namaKategori, array $tambahan = []): void
    {
        PosProduct::query()->updateOrCreate(['id_produk_pos' => $id], $tambahan + [
            'id_induk_pos' => $p['id_induk'] ?? null,
            'nama' => mb_substr((string) ($p['name'] ?? ''), 0, 200),
            'deskripsi' => $this->deskripsi($p['description'] ?? null),
            'url_foto' => $this->tautan($p['image'] ?? null),
            'sku' => filled($p['sku'] ?? null) ? mb_substr((string) $p['sku'], 0, 100) : null,
            'harga' => max(0, (int) round((float) ($p['price'] ?? 0))),
            'id_kategori_pos' => $p['product_category_id'] ?? null,
            'nama_kategori' => $namaKategori ?: null,
            'punya_varian' => (bool) ($p['has_variant'] ?? false),
            'punya_opsi' => (bool) ($p['has_modifier'] ?? false),
            ...$this->kolomStok($p),
            'hilang_sejak' => null,
            'diperbarui_pos' => $this->waktu($p['updated_at'] ?? null),
            'waktu_impor' => now(),
        ]);
    }

    // Grup Opsi Tambahan satu produk beserta isinya; yang terhapus atau kosong dibuang.
    /**
     * @return list<array{id: string, nama: string, satuSaja: bool, minimal: int, maksimal: int, opsi: list<array{id: string, nama: string, harga: int}>}>
     *
     * @throws PawoonException
     */
    public function grupOpsi(PosIntegration $integrasi, string $idProduk): array
    {
        return $this->auth->denganToken($integrasi, function (string $token) use ($idProduk): array {
            $sah = fn (array $b): bool => filled($b['id'] ?? null) && filled($b['name'] ?? null) && PawoonClient::belumDihapus($b);
            $hasil = [];

            foreach (array_filter($this->client->semuaHalaman('/products/'.rawurlencode($idProduk).'/modifier-groups', [], $token), $sah) as $grup) {
                $isi = array_filter($this->client->semuaHalaman('/modifier-groups/'.rawurlencode((string) $grup['id']).'/modifiers', [], $token), $sah);

                if ($isi === []) {
                    continue;
                }

                $hasil[] = [
                    'id' => (string) $grup['id'],
                    'nama' => (string) $grup['name'],
                    'satuSaja' => (bool) ($grup['is_one_option'] ?? false),
                    'minimal' => max(0, (int) ($grup['min_selected'] ?? 0)),
                    // Nol berarti tanpa batas.
                    'maksimal' => max(0, (int) ($grup['max_selected'] ?? 0)),
                    'opsi' => array_values(array_map(fn (array $o): array => [
                        'id' => (string) $o['id'],
                        'nama' => (string) $o['name'],
                        'harga' => max(0, (int) round((float) ($o['price'] ?? 0))),
                    ], $isi)),
                ];
            }

            return $hasil;
        });
    }

    // Disaring lagi di sini karena filter di sisi Pawoon belum diuji dengan akun asli.
    /** @param  array<string, mixed>  $p */
    private function dijual(array $p): bool
    {
        return filled($p['id'] ?? null) && PawoonClient::belumDihapus($p) && (($p['sellable'] ?? false) || $this->habisStok($p));
    }

    // Produk yang Pawoon tutup penjualannya karena stok 0 tetap dianggap ada, supaya pemetaan menunya tidak putus.
    /** @param  array<string, mixed>  $p */
    private function habisStok(array $p): bool
    {
        return ($p['stock_tracked'] ?? false) && ($p['is_sellable_by_stock'] ?? false) && (int) ($p['qty'] ?? 0) <= 0;
    }

    // Kolom stok dari satu produk Pawoon. Semua produk yang stoknya dicatat dibatasi, walau Pawoon masih mengizinkan dijual (KT-117).
    /**
     * @param  array<string, mixed>  $p
     * @return array{stok_membatasi: bool, stok: ?int, stok_dibaca: Carbon}
     */
    private function kolomStok(array $p): array
    {
        $lacak = (bool) ($p['stock_tracked'] ?? false);

        return [
            'stok_membatasi' => $lacak,
            'stok' => $lacak && isset($p['qty']) ? (int) floor((float) $p['qty']) : null,
            'stok_dibaca' => now(),
        ];
    }

    // Perbarui stok dan harga produk yang sudah ada di cache, dengan satu panggilan daftar produk. Murah dipanggil
    // sering: menu dan pemetaan tidak disentuh. Mengembalikan jumlah produk yang stoknya berubah.
    /** @throws PawoonException */
    public function segarkanStok(PosIntegration $integrasi): int
    {
        $outlet = $integrasi->id_outlet_pos ?? throw new LogicException('Outlet Pawoon belum dipilih.');

        $daftar = collect($this->auth->denganToken($integrasi, fn (string $token): array => $this->client->semuaHalaman('/products', ['outlet_id' => $outlet], $token)))
            ->filter(fn (array $p): bool => filled($p['id'] ?? null))->keyBy(fn (array $p): string => (string) $p['id']);

        // Daftar kosong lebih mungkin gangguan; stok lama dibiarkan.
        if ($daftar->isEmpty()) {
            return 0;
        }

        $berubah = 0;

        foreach (PosProduct::query()->whereNull('hilang_sejak')->get() as $produk) {
            $p = $daftar->get($produk->id_produk_pos);

            if ($p === null) {
                continue;
            }

            $kolom = $this->kolomStok($p);
            $beda = $produk->stok_membatasi !== $kolom['stok_membatasi'] || $produk->stok !== $kolom['stok'];

            // Harga induk bervarian tidak diambil dari sini; lihat segarkanHargaVarian.
            if (! $produk->punya_varian && isset($p['price'])) {
                $kolom['harga'] = $this->rupiah($p['price']);
            }

            $produk->update($kolom);
            $berubah += (int) $beda;
        }

        return $berubah;
    }

    // Harga varian hanya bisa dibaca per produk induk, jadi dibatasi pada induk yang sudah dipetakan.
    /** @throws PawoonException */
    public function segarkanHargaVarian(PosIntegration $integrasi): void
    {
        $outlet = $integrasi->id_outlet_pos ?? throw new LogicException('Outlet Pawoon belum dipilih.');

        foreach (PosProduct::query()->utama()->tersedia()->where('punya_varian', true)->whereHas('pemetaan')->get() as $induk) {
            $varian = $this->auth->denganToken($integrasi, fn (string $token): array => $this->client->semuaHalaman(
                '/products/'.rawurlencode($induk->id_produk_pos).'/variants', ['outlet_id' => $outlet], $token));

            foreach ($varian as $v) {
                if (filled($v['id'] ?? null) && isset($v['price'])) {
                    PosProduct::query()->where('id_induk_pos', $induk->id_produk_pos)->where('id_produk_pos', (string) $v['id'])
                        ->update(['harga' => $this->rupiah($v['price'])]);
                }
            }

            // Sama seperti pembaruan penuh: harga induk mengikuti varian termurah yang dijual.
            $berharga = array_filter(array_map(fn (array $v): int => $this->rupiah($v['price'] ?? 0), array_filter($varian, $this->dijual(...))));

            if ($berharga !== []) {
                $induk->update(['harga' => min($berharga)]);
            }
        }
    }

    // Harga Pawoon dibulatkan ke rupiah utuh.
    private function rupiah(mixed $nilai): int
    {
        return max(0, (int) round((float) $nilai));
    }

    // Varian disimpan mencatat induknya; induk mewakili semuanya dengan harga varian termurah.
    // Induk tanpa varian yang dijual tampil hanya bila berharga. TBD: KT-21.
    /**
     * @param  list<array<string, mixed>>  $produk
     * @return list<array<string, mixed>>
     *
     * @throws PawoonException
     */
    private function pecahVarian(array $produk, string $outlet, string $token): array
    {
        $hasil = [];

        foreach ($produk as $induk) {
            if (! ($induk['has_variant'] ?? false) || ! $this->dijual($induk)) {
                $hasil[] = $induk;

                continue;
            }

            $namaInduk = (string) ($induk['name'] ?? '');

            // Pawoon menolak daftar varian (HTTP 400) bila outlet tidak disebut.
            $daftarVarian = $this->client->semuaHalaman('/products/'.rawurlencode((string) $induk['id']).'/variants', ['outlet_id' => $outlet], $token);

            $dijual = array_filter($daftarVarian, $this->dijual(...));

            if ($dijual !== []) {
                // Harga induk di Pawoon tidak dipakai kasir, jadi diganti harga varian termurah.
                $berharga = array_filter(array_map(fn (array $v): float => (float) ($v['price'] ?? 0), $dijual));
                $hasil[] = ['price' => $berharga === [] ? 0 : min($berharga)] + $induk;
            } elseif ((float) ($induk['price'] ?? 0) > 0) {
                $hasil[] = $induk;
            }

            foreach ($daftarVarian as $varian) {
                $nama = (string) ($varian['name'] ?? '');
                // Nama induk ditambahkan bila nama varian belum memuatnya.
                $varian['name'] = mb_stripos($nama, $namaInduk) === false ? "{$namaInduk} - {$nama}" : $nama;
                $varian['product_category_id'] ??= $induk['product_category_id'] ?? null;
                $varian['has_variant'] = false;
                $varian['id_induk'] = (string) $induk['id'];

                // Varian tanpa deskripsi atau foto sendiri meminjam milik induknya.
                foreach (['description', 'image'] as $isian) {
                    if (in_array($varian[$isian] ?? null, [null, '', 'null'], true)) {
                        $varian[$isian] = $induk[$isian] ?? null;
                    }
                }

                $hasil[] = $varian;
            }
        }

        return $hasil;
    }

    // Deskripsi dibersihkan dari tag dan dipotong sesuai batas form menu.
    private function deskripsi(mixed $nilai): ?string
    {
        $teks = is_string($nilai) && $nilai !== 'null' ? trim(strip_tags($nilai)) : '';

        return $teks === '' ? null : mb_substr($teks, 0, 1000);
    }

    // Tautan foto yang kosong atau terlalu panjang dianggap tidak ada.
    private function tautan(mixed $nilai): ?string
    {
        return is_string($nilai) && str_starts_with($nilai, 'https://') && strlen($nilai) <= 500 ? $nilai : null;
    }

    // Waktu dari Pawoon disamakan ke zona waktu aplikasi; isian aneh diabaikan.
    private function waktu(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || $nilai === '' || $nilai === 'null') {
            return null;
        }

        try {
            return Carbon::parse($nilai)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
