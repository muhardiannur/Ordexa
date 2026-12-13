<?php

namespace App\Services\Menu;

use App\Models\Menu;
use App\Models\MenuCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Daftar kategori menu tenant aktif: tambah, ubah nama (nama yang sudah dipakai ditolak), dan hapus
 * yang tidak dipakai menu. Menu menyimpan nama kategori sebagai teks, jadi ubah nama ikut memperbarui menu.
 * Beda huruf besar kecil dianggap kategori yang sama. Butuh tenant aktif. TBD: KT-116.
 */
class KategoriMenu
{
    public const MAKS_NAMA = 100;

    // Batas kategori per tenant untuk penambahan manual (modal Kelola Kategori dan form menu). Impor Pawoon tidak dibatasi.
    public const MAKS_KATEGORI = 30;

    // Kategori beserta jumlah menunya, urut nama. Nama yang hanya ada di menu ikut dihitung.
    /** @return list<array{id: ?int, nama: string, jumlah: int}> */
    public function daftar(): array
    {
        $jumlah = Menu::query()->selectRaw('kategori, count(*) as total')->groupBy('kategori')->pluck('total', 'kategori');
        $hasil = [];

        foreach (MenuCategory::query()->orderBy('id_kategori')->get() as $k) {
            $hasil[mb_strtolower($k->nama)] = ['id' => $k->id_kategori, 'nama' => $k->nama, 'jumlah' => 0];
        }

        // Nama yang dipakai menu tapi belum punya baris (data lama atau jalur lain) tetap tampil.
        foreach ($jumlah as $nama => $total) {
            $kunci = mb_strtolower((string) $nama);
            $hasil[$kunci] ??= ['id' => null, 'nama' => (string) $nama, 'jumlah' => 0];
            $hasil[$kunci]['jumlah'] += (int) $total;
        }

        $hasil = array_values($hasil);
        usort($hasil, fn (array $a, array $b): int => strcasecmp($a['nama'], $b['nama']));

        return $hasil;
    }

    // Nama kategori saja, untuk filter T-05 dan dropdown T-06.
    /** @return list<string> */
    public function nama(): array
    {
        return array_column($this->daftar(), 'nama');
    }

    // Pakai ejaan kategori yang sudah ada; bila belum ada, dibuat. Dipakai form menu dan impor Pawoon.
    public function pastikan(string $nama): string
    {
        $nama = $this->bersihkan($nama);

        $ada = MenuCategory::query()->whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->first()
            ?? MenuCategory::query()->create(['nama' => $nama]);

        return $ada->nama;
    }

    // Menu terhubung ikut pindah kategori bila kategori produknya berubah di Pawoon. Hanya menu yang kategorinya masih
    // sama dengan kategori lama di Pawoon yang diubah, jadi kategori yang sudah diganti Owner sendiri tidak ditimpa.
    // Produk yang kini tanpa kategori masuk "Lainnya" (KT-24). Mengembalikan nama menu yang berpindah.
    /**
     * @param  array<string, array{0: ?string, 1: ?string}>  $perubahan  id produk POS => [kategori lama, kategori baru]
     * @return list<string>
     */
    public function ikutiPos(array $perubahan): array
    {
        $pindah = [];

        foreach ($perubahan as $idProduk => [$lama, $baru]) {
            $lamaMenu = mb_strtolower($lama ?? MenuImporter::TANPA_KATEGORI);

            $menu = Menu::query()->whereHas('pemetaan', fn ($q) => $q->where('id_produk_pos', $idProduk))
                ->whereRaw('lower(kategori) = ?', [$lamaMenu])->get();

            if ($menu->isEmpty()) {
                continue;
            }

            // Kategori baru baru dibuat bila ada menu yang pindah, supaya tidak menambah kategori kosong.
            $tujuan = $this->pastikan($baru ?? MenuImporter::TANPA_KATEGORI);

            foreach ($menu as $m) {
                $m->update(['kategori' => $tujuan]);
                $pindah[] = $m->nama_menu;
            }
        }

        return $pindah;
    }

    // Tambah kategori baru dari modal Kelola Kategori.
    public function tambah(string $nama): MenuCategory
    {
        $nama = $this->bersihkan($nama);

        if ($this->sudahAda($nama)) {
            throw ValidationException::withMessages(['nama' => "Kategori {$nama} sudah ada."]);
        }

        $this->pastikanMuat('nama');

        return MenuCategory::query()->create(['nama' => $nama]);
    }

    // Ganti nama kategori. Nama yang sudah dipakai kategori lain ditolak (tidak ada penggabungan);
    // mengubah huruf besar kecil nama sendiri boleh. Mengembalikan jumlah menu yang ikut berganti.
    public function ubahNama(MenuCategory $kategori, string $nama): int
    {
        $nama = $this->bersihkan($nama);

        return DB::transaction(function () use ($kategori, $nama): int {
            $kembar = MenuCategory::query()->whereKeyNot($kategori->getKey())->whereRaw('lower(nama) = ?', [mb_strtolower($nama)])->first();

            if ($kembar !== null) {
                throw ValidationException::withMessages(['nama' => "Kategori {$kembar->nama} sudah ada."]);
            }

            $pindah = Menu::query()->whereRaw('lower(kategori) = ?', [mb_strtolower($kategori->nama)])->update(['kategori' => $nama]);
            $kategori->update(['nama' => $nama]);

            return $pindah;
        });
    }

    // Hapus kategori yang tidak dipakai menu mana pun.
    public function hapus(MenuCategory $kategori): void
    {
        if ($this->jumlahMenu($kategori->nama) > 0) {
            throw ValidationException::withMessages(['kategori' => 'Pindahkan dulu menu di kategori ini sebelum menghapusnya.']);
        }

        $kategori->delete();
    }

    // Tolak penambahan kategori baru bila jumlahnya sudah mencapai batas. Dipakai juga oleh form menu. teks sendiri: tidak ada di Figma.
    public function pastikanMuat(string $kolom): void
    {
        if (count($this->daftar()) >= self::MAKS_KATEGORI) {
            throw ValidationException::withMessages([$kolom => 'Batas '.self::MAKS_KATEGORI.' kategori sudah tercapai. Hapus kategori yang tidak dipakai untuk menambah.']);
        }
    }

    // Banyak menu yang memakai nama kategori ini.
    public function jumlahMenu(string $nama): int
    {
        return Menu::query()->whereRaw('lower(kategori) = ?', [mb_strtolower($nama)])->count();
    }

    // Nama dirapikan; kosong ditolak dengan pesan untuk Owner.
    private function bersihkan(string $nama): string
    {
        $nama = trim((string) preg_replace('/\s+/u', ' ', $nama));

        if ($nama === '') {
            throw ValidationException::withMessages(['nama' => 'Nama kategori wajib diisi.']);
        }

        if (mb_strlen($nama) > self::MAKS_NAMA) {
            throw ValidationException::withMessages(['nama' => 'Nama kategori maksimal '.self::MAKS_NAMA.' karakter.']);
        }

        return $nama;
    }

    private function sudahAda(string $nama): bool
    {
        return collect($this->nama())->contains(fn (string $k): bool => mb_strtolower($k) === mb_strtolower($nama));
    }
}
