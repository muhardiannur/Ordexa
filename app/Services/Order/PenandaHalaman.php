<?php

namespace App\Services\Order;

use App\Models\Menu;
use App\Models\Tenant;
use App\Support\StatusToko;
use Illuminate\Support\Collection;

/**
 * Sidik isi halaman Customer (C-01, C-03, C-04). Halaman yang terbuka membandingkannya berkala dan
 * memuat ulang hanya bila berubah: harga, habis atau tersedia, dan toko tutup. Butuh tenant aktif.
 */
class PenandaHalaman
{
    public function __construct(private readonly DaftarMenu $menu) {}

    // C-01: angka stok sengaja tidak ikut, hanya bisa dipesan atau tidak.
    /** @param  Collection<int, Menu>  $daftar */
    public function menu(Tenant $tenant, Collection $daftar): string
    {
        return $this->sidik($tenant, $daftar->map(fn (Menu $m): array => [
            $m->getKey(),
            $m->harga,
            $this->menu->bisaDipesan($m),
            $m->grupOpsi->flatMap(fn ($g) => $this->menu->opsiDijual($g))->pluck('tambahan_harga', 'id_opsi')->all(),
        ])->all());
    }

    // C-03 dan C-04: hanya isi keranjang, supaya perubahan menu lain tidak memuat ulang halaman.
    /** @param  list<array<string, mixed>>  $isi  hasil Keranjang::isi */
    public function keranjang(Tenant $tenant, array $isi): string
    {
        return $this->sidik($tenant, array_map(fn (array $i): array => [$i['kunci'], $i['harga_satuan'], $i['galat']], $isi));
    }

    private function sidik(Tenant $tenant, array $isi): string
    {
        return md5((string) json_encode([StatusToko::kendala($tenant)['jenis'] ?? null, $isi]));
    }
}
