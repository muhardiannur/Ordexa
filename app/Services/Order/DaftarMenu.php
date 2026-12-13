<?php

namespace App\Services\Order;

use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menu yang dilihat Customer (C-01, C-02) dan aturan pilihannya, dipakai juga untuk memeriksa
 * keranjang dan checkout supaya aturannya hanya ada di satu tempat. Butuh tenant aktif.
 */
class DaftarMenu
{
    // Hanya menu yang terhubung ke produk POS (MNU-6); yang habis tetap ikut.
    // Urut kategori lalu nama, tanpa pagination.
    /** @return Collection<int, Menu> */
    public function semua(): Collection
    {
        return $this->query()->get()->sortBy([
            fn (Menu $a, Menu $b): int => strnatcasecmp($a->kategori, $b->kategori),
            fn (Menu $a, Menu $b): int => strnatcasecmp($a->nama_menu, $b->nama_menu),
        ])->values();
    }

    // Menu tertentu saja, untuk memeriksa isi keranjang.
    /**
     * @param  list<int>  $id
     * @return Collection<int, Menu> dengan id_menu sebagai kunci
     */
    public function ambil(array $id): Collection
    {
        return $this->query()->whereIn('id_menu', $id)->get()->keyBy('id_menu');
    }

    // Pilihan yang masih dijual: varian yang hilang atau Rp0 di Pawoon disembunyikan.
    /** @return Collection<int, MenuOption> */
    public function opsiDijual(MenuOptionGroup $grup): Collection
    {
        return $grup->opsi->filter(fn (MenuOption $o): bool => $o->id_produk_pos === null
            || (! $o->variannyaHilang() && (int) $o->produkVarian->harga > 0))->values();
    }

    // Batas pilih satu grup; grup wajib minimal 1.
    /** @return array{min: int, maks: int} */
    public function batas(MenuOptionGroup $grup): array
    {
        $min = $grup->wajib ? max(1, $grup->min_pilih) : 0;

        return ['min' => $min, 'maks' => max($min, $grup->maks_pilih, 1)];
    }

    // Tersedia dan semua grup wajibnya masih punya cukup pilihan.
    public function bisaDipesan(Menu $menu): bool
    {
        return $menu->tersedia && ! $menu->stokHabis() && $menu->grupOpsi->every(
            fn (MenuOptionGroup $g): bool => $this->opsiDijual($g)->count() >= $this->batas($g)['min'],
        );
    }

    // Periksa satu pilihan pelanggan dan hitung harganya dari database.
    /**
     * @param  list<int>  $idOpsi
     * @return array{galat: ?string, harga: int, opsi: list<array<string, mixed>>}
     */
    public function periksa(?Menu $menu, array $idOpsi): array
    {
        $gagal = fn (string $pesan): array => ['galat' => $pesan, 'harga' => 0, 'opsi' => []];

        // Teks galat di sini teks sendiri: tidak ada di Figma.
        if ($menu === null) {
            return $gagal('Menu ini sudah tidak dijual.');
        }

        if (! $this->bisaDipesan($menu)) {
            return $gagal('Menu ini sedang habis.');
        }

        $harga = $menu->harga;
        $terpilih = [];

        foreach ($menu->grupOpsi as $grup) {
            $pilihan = $this->opsiDijual($grup)->whereIn('id_opsi', $idOpsi);
            $batas = $this->batas($grup);

            if ($pilihan->count() < $batas['min']) {
                return $gagal("Pilih {$grup->nama_grup} dulu.");
            }

            if ($pilihan->count() > $batas['maks']) {
                return $gagal("{$grup->nama_grup} paling banyak {$batas['maks']} pilihan.");
            }

            // Nomor asal Pawoon ikut disalin untuk pengiriman ke POS.
            foreach ($pilihan as $opsi) {
                $harga += $opsi->tambahan_harga;
                $terpilih[] = [
                    'nama_grup' => $grup->nama_grup,
                    'nama_opsi' => $opsi->nama_opsi,
                    'tambahan_harga' => $opsi->tambahan_harga,
                ] + array_filter(['id_produk_pos' => $opsi->id_produk_pos, 'id_opsi_pos' => $opsi->id_opsi_pos]);
            }
        }

        // Ada pilihan yang tidak lagi dimiliki menu ini.
        if (count($terpilih) !== count($idOpsi)) {
            return $gagal('Pilihan menu ini sudah berubah. Hapus lalu pilih lagi.');
        }

        return ['galat' => null, 'harga' => $harga, 'opsi' => $terpilih];
    }

    // Menu terhubung beserta grup, pilihan, dan produk variannya.
    private function query(): Builder
    {
        return Menu::query()->terpetakan()->with([
            'pemetaan.produk',
            'grupOpsi' => fn ($q) => $q->orderBy('id_grup'),
            'grupOpsi.opsi' => fn ($q) => $q->orderBy('id_opsi'),
            'grupOpsi.opsi.produkVarian',
        ]);
    }
}
