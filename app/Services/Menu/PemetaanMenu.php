<?php

namespace App\Services\Menu;

use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Models\PosIntegration;
use App\Models\PosProduct;
use App\Support\KuotaPaket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya penulis menu_pos_mappings dari form (T-06 dan T-14), jadi aturan 1:1 ada di satu
 * tempat. Butuh tenant aktif. Pesan galat di sini teks sendiri: tidak ada di Figma.
 */
class PemetaanMenu
{
    // Pembuat grup varian mengikuti pasangan yang baru.
    public function __construct(private readonly VarianMenu $varian) {}

    // T-06: pasang atau lepas produk untuk satu menu.
    public function pasang(Menu $menu, ?string $idProduk): bool
    {
        return DB::transaction(function () use ($menu, $idProduk): bool {
            KuotaPaket::kunci();
            $lama = MenuPosMapping::query()->where('id_menu', $menu->getKey())->first();

            // Tidak berubah: dibiarkan, termasuk pasangan yang produknya sedang hilang.
            if ($lama?->id_produk_pos === $idProduk) {
                return false;
            }

            if ($idProduk !== null) {
                $produk = PosProduct::query()->tersedia()->utama()->where('id_produk_pos', $idProduk)->first()
                    ?? $this->tolak('id_produk_pos', 'Produk ini tidak ditemukan di Pawoon. Pilih produk lain.');
                $pemakai = $produk->pemetaan()->with('menu')->first();

                if ($pemakai !== null) {
                    $this->tolak('id_produk_pos', "Produk ini sudah dipakai menu {$pemakai->menu->nama_menu}.");
                }
            }

            $lama?->delete();

            if ($idProduk !== null) {
                MenuPosMapping::query()->create(['id_menu' => $menu->getKey(), 'id_produk_pos' => $idProduk]);
            }

            $this->varian->selaraskan([(int) $menu->getKey()]);

            return $idProduk !== null;
        });
    }

    // T-14 "Simpan Pemetaan": semua perubahan dari semua halaman, berhasil semua atau tidak sama sekali.
    /**
     * @param  array<string|int, int|null>  $ubah  id_produk_pos => id_menu, null berarti dilepas
     * @return list<int> nomor menu yang mendapat pasangan baru
     */
    public function simpan(array $ubah): array
    {
        return DB::transaction(function () use ($ubah): array {
            // Kunci yang sama dengan pembaruan produk, supaya keduanya tidak saling menimpa pasangan.
            PosIntegration::query()->lockForUpdate()->first();
            KuotaPaket::kunci();

            $idProduk = array_map('strval', array_keys($ubah));
            $dipakai = array_values(array_filter($ubah, fn (?int $id): bool => $id !== null));
            $produk = PosProduct::query()->utama()->whereIn('id_produk_pos', $idProduk)->get()->keyBy('id_produk_pos');
            $menu = Menu::query()->whereIn('id_menu', $dipakai)->get()->keyBy('id_menu');
            $pasangan = MenuPosMapping::query()->with('produk')->get();

            if (count($dipakai) !== count(array_unique($dipakai))) {
                $this->tolak('pemetaan', 'Satu menu hanya bisa dihubungkan ke satu produk Pawoon.');
            }

            foreach ($ubah as $id => $idMenu) {
                $barang = $produk->get($id) ?? $this->tolak('pemetaan', 'Daftar produk sudah berubah. Muat ulang halaman, lalu coba lagi.');

                if ($idMenu === null) {
                    continue;
                }

                $pilihan = $menu->get($idMenu) ?? $this->tolak('pemetaan', 'Menu yang dipilih sudah tidak ada. Muat ulang halaman.');
                $tetap = $pasangan->firstWhere('id_produk_pos', (string) $id)?->id_menu === $idMenu;

                if (! $tetap && $barang->hilang_sejak !== null) {
                    $this->tolak('pemetaan', "Produk {$barang->nama} tidak ditemukan di Pawoon.");
                }

                $lain = $pasangan->first(fn (MenuPosMapping $p): bool => $p->id_menu === $idMenu && $p->id_produk_pos !== (string) $id);

                // Pasangan ke produk yang sudah hilang boleh diambil alih tanpa dilepas dulu.
                if ($lain !== null && ! in_array($lain->id_produk_pos, $idProduk, true) && $lain->produk?->hilang_sejak === null && $lain->produk !== null) {
                    $this->tolak('pemetaan', "Menu {$pilihan->nama_menu} sudah dipakai produk {$lain->produk->nama}.");
                }
            }

            $baru = array_values(array_filter($ubah, fn (?int $id, string|int $p): bool => $id !== null
                && $pasangan->firstWhere('id_produk_pos', (string) $p)?->id_menu !== $id, ARRAY_FILTER_USE_BOTH));

            // Dilepas dulu semua, baru dipasang, supaya tukar pasangan tidak bentrok.
            MenuPosMapping::query()->where(fn ($q) => $q->whereIn('id_produk_pos', $idProduk)->orWhereIn('id_menu', $dipakai))->delete();

            foreach ($ubah as $id => $idMenu) {
                if ($idMenu !== null) {
                    MenuPosMapping::query()->create(['id_menu' => $idMenu, 'id_produk_pos' => (string) $id]);
                }
            }

            $this->varian->selaraskan();

            return $baru;
        });
    }

    // Galat ditampilkan di isian yang bersangkutan.
    private function tolak(string $isian, string $pesan): never
    {
        throw ValidationException::withMessages([$isian => $pesan]);
    }
}
