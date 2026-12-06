<?php

namespace App\Services\Menu;

use App\Models\Menu;
use Illuminate\Support\Facades\DB;

/**
 * Menyamakan harga menu yang terpetakan dengan harga produk Pawoon, termasuk selisih tiap varian.
 * Harga Rp0 tidak disalin supaya pelanggan tidak bisa memesan gratis. Harga opsi tambahan diurus
 * PelengkapMenu karena harus dibaca dari Pawoon. Butuh tenant aktif.
 */
class HargaMenu
{
    // Samakan semua menu, atau hanya menu yang nomornya disebut; kembalikan nama menu yang harganya berubah.
    /**
     * @param  list<int>|null  $idMenu
     * @return list<string>
     */
    public function selaraskan(?array $idMenu = null): array
    {
        return DB::transaction(function () use ($idMenu): array {
            $menu = Menu::query()->terpetakan()->with(['pemetaan.produk', 'grupOpsi.opsi.produkVarian'])
                ->when($idMenu !== null, fn ($q) => $q->whereIn('id_menu', $idMenu))
                ->orderBy('nama_menu')->orderBy('id_menu')->lockForUpdate()->get();
            $berubah = [];

            foreach ($menu as $m) {
                $harga = $m->hargaPos();

                if ($harga === null) {
                    continue;
                }

                $ganti = $m->harga !== $harga;
                $m->update(['harga' => $harga]);

                // Tambahan harga tiap varian dihitung ulang terhadap varian termurah.
                foreach ($m->opsiVarianBerharga() as $o) {
                    $selisih = $o->produkVarian->harga - $harga;
                    $ganti = $ganti || $o->tambahan_harga !== $selisih;
                    $o->update(['tambahan_harga' => $selisih]);
                }

                if ($ganti) {
                    $berubah[] = $m->nama_menu;
                }
            }

            return $berubah;
        });
    }
}
