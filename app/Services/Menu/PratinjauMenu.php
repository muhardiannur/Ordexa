<?php

namespace App\Services\Menu;

use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use Illuminate\Support\Collection;

/**
 * Data produk Pawoon yang ditampilkan di form T-06 begitu produknya dipilih, sebelum disimpan.
 * Menu tidak ditulis di sini; hanya cache produk yang disegarkan. Butuh tenant aktif.
 */
class PratinjauMenu
{
    // Penyusun grup varian, perapi grup Pawoon, dan pembaca produk.
    public function __construct(
        private readonly VarianMenu $varian,
        private readonly PelengkapMenu $pelengkap,
        private readonly PawoonProductService $pawoon,
    ) {}

    // Yang sudah ada di cache produk, jadi langsung bisa dipakai form tanpa menghubungi Pawoon.
    /**
     * @param  Collection<int, PosProduct>  $daftar
     * @return array<string, array{nama: string, kategori: string, deskripsi: string, foto: ?string, harga: int, varian: ?array<string, mixed>, adaOpsi: bool, segar: bool}>
     */
    public function produk(Collection $daftar): array
    {
        $varian = $this->varian->pratinjau($daftar->pluck('id_produk_pos')->all());
        $terhubung = PosIntegration::query()->exists();

        return $daftar->mapWithKeys(fn (PosProduct $p): array => [$p->id_produk_pos => [
            'nama' => mb_substr($p->nama, 0, 150),
            'kategori' => (string) $p->nama_kategori,
            'deskripsi' => (string) $p->deskripsi,
            'foto' => $this->pelengkap->fotoDiizinkan($p->url_foto) ? $p->url_foto : null,
            'harga' => $p->hilang_sejak === null ? (int) $p->harga : 0,
            'varian' => $varian[$p->id_produk_pos] ?? null,
            'adaOpsi' => $terhubung && $p->punya_opsi && $p->hilang_sejak === null,
            // Bisa dibaca ulang dari Pawoon saat dipilih.
            'segar' => $terhubung && $p->hilang_sejak === null,
        ]])->all();
    }

    // Baca ulang satu produk dari Pawoon beserta Opsi Tambahannya, supaya form memakai data terbaru.
    /**
     * @return array{info: ?array<string, mixed>, grup: list<array<string, mixed>>, harga: list<string>} info null = tidak dijual lagi
     *
     * @throws PawoonException
     */
    public function segarkan(PosProduct $produk): array
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null) {
            return ['info' => $this->produk(collect([$produk]))[$produk->id_produk_pos], 'grup' => [], 'harga' => []];
        }

        $hasil = $this->pawoon->segarkan($integrasi, $produk->id_produk_pos);

        if (! $hasil['ada']) {
            return ['info' => null, 'grup' => [], 'harga' => $hasil['harga']];
        }

        $produk->refresh();
        // Opsi Tambahan tidak disimpan di cache produk, jadi selalu diambil langsung.
        $grup = $produk->punya_opsi ? $this->pelengkap->susunGrup($this->pawoon->grupOpsi($integrasi, $produk->id_produk_pos)) : [];

        return ['info' => $this->produk(collect([$produk]))[$produk->id_produk_pos], 'grup' => $grup, 'harga' => $hasil['harga']];
    }
}
