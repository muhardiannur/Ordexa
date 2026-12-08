<?php

namespace App\Services\Menu;

/**
 * "Cocokkan Otomatis" T-14: usulan pasangan produk Pawoon dan menu dari kemiripan nama.
 * Nama yang sama persis mengikuti Pawoon walau sudah terpasang ke yang lain. Selebihnya
 * sengaja hati-hati karena pasangan salah berarti dapur menerima menu yang salah; yang ragu
 * dibiarkan kosong untuk dipilih Owner. TBD: KT-29.
 *
 * Aturan nilai, dari yang paling yakin:
 * 1. nama sama (huruf besar, tanda baca, dan spasi diabaikan);
 * 2. beda satu salah ketik pada satu kata: huruf kembar kurang atau lebih (late, latte),
 *    atau satu huruf pada kata yang cukup panjang.
 * Nama dengan kata tambahan (Americano dan Americano Latte) dianggap menu berbeda, tidak diusulkan.
 */
class PencocokMenu
{
    // Rapikan pasangan yang sedang tampil: nama sama persis dipasangkan ulang, lalu yang masih kosong diisi dari nama mirip.
    /**
     * @param  array<string|int, string>  $produk  id_produk_pos => nama, semua yang masih ada
     * @param  array<int, string>  $menu  id_menu => nama, semua menu
     * @param  array<string|int, ?int>  $kini  id_produk_pos => id_menu yang sedang tampil
     * @return array<string|int, ?int> id_produk_pos => id_menu sesudah dirapikan
     */
    public function selaraskan(array $produk, array $menu, array $kini): array
    {
        $hasil = [];

        foreach (array_keys($produk) as $id) {
            $hasil[$id] = $kini[$id] ?? null;
        }

        $menuPerNama = $this->perNama($menu);

        foreach ($this->perNama($produk) as $nama => $idProduk) {
            // Nama kembar di salah satu sisi tidak bisa dipastikan, jadi pilihan yang ada dibiarkan.
            if (count($idProduk) !== 1 || count($menuPerNama[$nama] ?? []) !== 1) {
                continue;
            }

            $idMenu = $menuPerNama[$nama][0];

            // Menu itu dilepas dulu dari produk lain yang memegangnya.
            foreach (array_keys($hasil, $idMenu, true) as $lain) {
                $hasil[$lain] = null;
            }

            $hasil[$idProduk[0]] = $idMenu;
        }

        $produkKosong = array_filter($produk, fn (string|int $id): bool => $hasil[$id] === null, ARRAY_FILTER_USE_KEY);
        $menuKosong = array_diff_key($menu, array_flip(array_filter($hasil)));

        foreach ($this->cocokkan($produkKosong, $menuKosong) as $idProduk => $idMenu) {
            $hasil[$idProduk] = $idMenu;
        }

        return $hasil;
    }

    // Kelompokkan id menurut nama yang sudah dirapikan.
    /** @return array<string, list<string|int>> */
    private function perNama(array $daftar): array
    {
        $kelompok = [];

        foreach ($daftar as $id => $nama) {
            if (($kata = $this->kata($nama)) !== []) {
                $kelompok[implode(' ', $kata)][] = $id;
            }
        }

        return $kelompok;
    }

    // Pasangkan dari nilai tertinggi; satu produk satu menu, pilihan yang seimbang dilewati.
    /**
     * @param  array<string|int, string>  $produk  id_produk_pos => nama, hanya yang masih bebas
     * @param  array<int, string>  $menu  id_menu => nama, hanya yang masih bebas
     * @return array<string, int> id_produk_pos => id_menu
     */
    public function cocokkan(array $produk, array $menu): array
    {
        $calon = [];

        foreach ($produk as $idProduk => $namaProduk) {
            foreach ($menu as $idMenu => $namaMenu) {
                $nilai = $this->nilai($namaProduk, $namaMenu);

                if ($nilai > 0) {
                    $calon[(string) round($nilai, 4)][] = [(string) $idProduk, $idMenu];
                }
            }
        }

        krsort($calon, SORT_NUMERIC);
        $hasil = [];
        $produkTerpakai = $menuTerpakai = [];

        foreach ($calon as $pasangan) {
            $bebas = array_filter($pasangan, fn (array $p): bool => ! isset($produkTerpakai[$p[0]]) && ! isset($menuTerpakai[$p[1]]));
            $jumlahProduk = array_count_values(array_column($bebas, 0));
            $jumlahMenu = array_count_values(array_column($bebas, 1));

            foreach ($bebas as [$idProduk, $idMenu]) {
                if ($jumlahProduk[$idProduk] === 1 && $jumlahMenu[$idMenu] === 1) {
                    $hasil[$idProduk] = $idMenu;
                }

                // Yang seimbang juga ditandai terpakai, supaya tidak diambil pilihan yang lebih lemah.
                $produkTerpakai[$idProduk] = $menuTerpakai[$idMenu] = true;
            }
        }

        return $hasil;
    }

    // Nilai kemiripan dua nama, 0 berarti tidak diusulkan.
    private function nilai(string $a, string $b): float
    {
        $kataA = $this->kata($a);
        $kataB = $this->kata($b);

        if ($kataA === [] || $kataB === []) {
            return 0;
        }

        if (implode('', $kataA) === implode('', $kataB)) {
            return 1;
        }

        $sisaA = array_values(array_diff($kataA, $kataB));
        $sisaB = array_values(array_diff($kataB, $kataA));

        // Hanya jumlah kata yang sama dengan satu kata salah ketik; kata tambahan berarti menu lain.
        if (count($kataA) !== count($kataB) || count($sisaA) !== 1 || count($sisaB) !== 1) {
            return 0;
        }

        return $this->salahKetik($sisaA[0], $sisaB[0]) ? 0.95 : 0;
    }

    // Huruf kembar yang kurang atau lebih dimaafkan di kata apa pun; beda lain hanya di kata panjang.
    // Kata berangka tidak boleh beda sama sekali (ukuran, varian, nomor paket).
    private function salahKetik(string $a, string $b): bool
    {
        if (preg_match('/\d/', $a.$b)) {
            return false;
        }

        $rapat = fn (string $kata): string => (string) preg_replace('/(\p{L})\1+/u', '$1', $kata);

        return $rapat($a) === $rapat($b) || (min(strlen($a), strlen($b)) >= 5 && levenshtein($a, $b) <= 1);
    }

    // Nama dipecah jadi kata huruf kecil tanpa tanda baca.
    /** @return list<string> */
    private function kata(string $nama): array
    {
        $bersih = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($nama)));

        return $bersih === '' ? [] : array_values(array_unique(explode(' ', $bersih)));
    }
}
