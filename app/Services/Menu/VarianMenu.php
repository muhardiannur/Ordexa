<?php

namespace App\Services\Menu;

use App\Models\Menu;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Models\PosProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menjaga grup "Varian" menu tetap sesuai varian produk induk pasangannya. Menu terhubung ke induk,
 * tiap pilihan mencatat produk variannya. Nama dan harga yang sudah ada tidak ditimpa. Pilihan yang
 * variannya hilang tidak dihapus, hanya dianggap tidak dijual. Butuh tenant aktif. TBD: KT-21.
 */
class VarianMenu
{
    public const NAMA_GRUP = 'Varian';

    // Batas pilihan per grup, sama dengan form T-06. TBD: KT-112.
    private const MAKS_OPSI = 30;

    // Selaraskan semua menu, atau hanya menu yang nomornya disebut.
    /** @param  list<int>|null  $idMenu */
    public function selaraskan(?array $idMenu = null): void
    {
        DB::transaction(function () use ($idMenu): void {
            $menu = Menu::query()->with(['pemetaan', 'grupOpsi.opsi'])
                ->when($idMenu !== null, fn ($q) => $q->whereIn('id_menu', $idMenu))
                ->orderBy('id_menu')->lockForUpdate()->get();
            $varian = PosProduct::query()->tersedia()->whereNotNull('id_induk_pos')
                ->orderBy('harga')->orderBy('id')->get()->groupBy('id_induk_pos');
            $nama = PosProduct::query()->utama()->pluck('nama', 'id_produk_pos');

            foreach ($menu as $m) {
                $induk = $m->pemetaan?->id_produk_pos;
                [$cocok, $usang] = $m->grupOpsi->where('dari_varian', true)->partition(fn (MenuOptionGroup $g): bool => $g->id_grup_pos === $induk);

                // Produk induk berganti id: nama yang diubah Owner dibawa ke grup baru.
                $warisan = $cocok->isEmpty() ? $this->warisan($usang) : null;

                // Pasangan dilepas atau diganti: grup varian produk lama tidak berlaku lagi.
                $usang->each->delete();

                if ($induk !== null && $varian->has($induk)) {
                    $grup = $this->isi($m, $cocok->first(), (string) $nama->get($induk, ''), $varian->get($induk));

                    if ($warisan !== null) {
                        $this->terapkan($grup, $warisan);
                    }
                }
            }
        });
    }

    // Buat grupnya bila belum ada, lalu tambahkan pilihan untuk varian yang belum tercatat.
    /** @param  Collection<int, PosProduct>  $varian  urut dari yang termurah */
    private function isi(Menu $menu, ?MenuOptionGroup $grup, string $namaInduk, Collection $varian): MenuOptionGroup
    {
        $grup ??= $menu->grupOpsi()->create([
            'id_grup_pos' => $menu->pemetaan->id_produk_pos,
            'dari_varian' => true,
            'nama_grup' => self::NAMA_GRUP,
            'wajib' => true,
            'min_pilih' => 1,
            'maks_pilih' => 1,
        ]);

        $lama = $grup->opsi()->pluck('id_produk_pos')->flip();
        $sisa = self::MAKS_OPSI - $lama->count();
        $baru = $this->pilihan($varian, $namaInduk)->reject(fn (array $o): bool => $lama->has($o['id_produk_pos']));

        foreach ($baru->take(max(0, $sisa)) as $opsi) {
            $grup->opsi()->create($opsi);
        }

        return $grup;
    }

    // Nama grup dan nama pilihan milik grup varian lama, dengan nama produk variannya sebagai kunci.
    /**
     * @param  Collection<int, MenuOptionGroup>  $usang
     * @return array{nama_grup: string, opsi: array<string, string>}|null
     */
    private function warisan(Collection $usang): ?array
    {
        $grup = $usang->first();

        if ($grup === null) {
            return null;
        }

        return [
            'nama_grup' => $grup->nama_grup,
            'opsi' => $grup->opsi->load('produkVarian')
                ->filter(fn (MenuOption $o): bool => $o->produkVarian !== null)
                ->mapWithKeys(fn (MenuOption $o): array => [$this->kunci($o->produkVarian->nama) => $o->nama_opsi])->all(),
        ];
    }

    // Pasang nama warisan ke grup baru; varian yang namanya tidak ditemukan memakai nama bawaan.
    /** @param  array{nama_grup: string, opsi: array<string, string>}  $warisan */
    private function terapkan(MenuOptionGroup $grup, array $warisan): void
    {
        $grup->update(['nama_grup' => $warisan['nama_grup']]);

        foreach ($grup->opsi()->with('produkVarian')->get() as $opsi) {
            $nama = $warisan['opsi'][$this->kunci((string) $opsi->produkVarian?->nama)] ?? null;

            if ($nama !== null) {
                $opsi->update(['nama_opsi' => $nama]);
            }
        }
    }

    // Nama varian untuk dibandingkan: huruf kecil, tanda baca dan spasi berlebih diabaikan.
    private function kunci(string $nama): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($nama)));
    }

    // Gambaran grup Varian tiap produk induk, untuk ditampilkan di T-06 sebelum pemetaan disimpan.
    /**
     * @param  array<int, string>  $idInduk
     * @return array<string, array{id_grup_pos: string, nama_grup: string, opsi: list<array{id_produk_pos: string, nama_opsi: string, tambahan_harga: int}>}>
     */
    public function pratinjau(array $idInduk): array
    {
        $nama = PosProduct::query()->utama()->whereIn('id_produk_pos', $idInduk)->pluck('nama', 'id_produk_pos');

        return PosProduct::query()->tersedia()->whereIn('id_induk_pos', $idInduk)
            ->orderBy('harga')->orderBy('id')->get()->groupBy('id_induk_pos')
            ->map(fn (Collection $varian, string $induk): array => [
                'id_grup_pos' => $induk,
                'nama_grup' => self::NAMA_GRUP,
                'opsi' => $this->pilihan($varian, (string) $nama->get($induk, ''))->take(self::MAKS_OPSI)->values()->all(),
            ])->all();
    }

    // Tambahan harga adalah selisih terhadap varian termurah.
    /**
     * @param  Collection<int, PosProduct>  $varian  urut dari yang termurah
     * @return Collection<int, array{id_produk_pos: string, nama_opsi: string, tambahan_harga: int}>
     */
    private function pilihan(Collection $varian, string $namaInduk): Collection
    {
        $termurah = $varian->first()->harga;

        return $varian->toBase()->map(fn (PosProduct $v): array => [
            'id_produk_pos' => $v->id_produk_pos,
            'nama_opsi' => $this->namaPilihan($v->nama, $namaInduk),
            'tambahan_harga' => max(0, $v->harga - $termurah),
        ]);
    }

    // "Uji Varian - S" menjadi "S"; nama yang tidak diawali nama induk dipakai utuh.
    private function namaPilihan(string $nama, string $namaInduk): string
    {
        $pendek = $namaInduk !== '' && mb_stripos($nama, $namaInduk) === 0
            ? trim(mb_substr($nama, mb_strlen($namaInduk)), " -\t")
            : $nama;

        return mb_substr($pendek === '' ? $nama : $pendek, 0, 100);
    }
}
