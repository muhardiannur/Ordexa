<?php

namespace App\Services\Order;

use App\Support\SesiPelanggan;
use Illuminate\Validation\ValidationException;

/**
 * C-02 dan C-03: keranjang di sesi server. Yang disimpan hanya pilihan pelanggan; harga selalu
 * dihitung ulang dari database. harga_dilihat adalah salinan server dari harga yang terakhir
 * ditampilkan, supaya checkout tahu bila harga berubah. TBD: KT-40.
 */
class Keranjang
{
    // Batas supaya sesi dan pesanan tetap wajar. TBD: KT-119.
    public const MAKS_JUMLAH = 99;

    public const MAKS_BARIS = 30;

    public function __construct(private readonly DaftarMenu $menu) {}

    // Isi keranjang dengan harga terkini; baris bermasalah diberi galat.
    /** @return list<array<string, mixed>> */
    public function isi(SesiPelanggan $sesi): array
    {
        $baris = $sesi->keranjang();
        $menu = $this->menu->ambil(array_column($baris, 'id_menu'));
        $hasil = [];

        foreach ($baris as $kunci => $b) {
            $m = $menu->get($b['id_menu']);
            $cek = $this->menu->periksa($m, $b['opsi']);

            $hasil[] = [
                'kunci' => (string) $kunci,
                'id_menu' => $b['id_menu'],
                'nama_menu' => $m?->nama_menu ?? $b['nama_menu'],
                'foto' => $m?->foto,
                'jumlah' => $b['jumlah'],
                'catatan' => $b['catatan'],
                'opsi' => $cek['opsi'],
                'harga_satuan' => $cek['harga'],
                'subtotal' => $cek['harga'] * $b['jumlah'],
                'harga_dilihat' => $b['harga_dilihat'],
                'galat' => $cek['galat'],
            ];
        }

        return $hasil;
    }

    // Jumlah porsi dan total untuk bar keranjang.
    /**
     * @param  list<array<string, mixed>>|null  $isi
     * @return array{jumlah_item: int, total: int}
     */
    public function ringkasan(SesiPelanggan $sesi, ?array $isi = null): array
    {
        $isi ??= $this->isi($sesi);

        return [
            'jumlah_item' => array_sum(array_column($isi, 'jumlah')),
            'total' => array_sum(array_column($isi, 'subtotal')),
        ];
    }

    // Tambah dari C-02; pilihan dan catatan yang sama persis digabung.
    /** @param  list<int|string>  $idOpsi */
    public function tambah(SesiPelanggan $sesi, int $idMenu, array $idOpsi, int $jumlah, ?string $catatan): void
    {
        $idOpsi = array_values(array_unique(array_map(intval(...), $idOpsi)));
        sort($idOpsi);

        $menu = $this->menu->ambil([$idMenu])->get($idMenu);
        $cek = $this->menu->periksa($menu, $idOpsi);

        if ($cek['galat'] !== null) {
            $this->tolak($cek['galat']);
        }

        $baris = $sesi->keranjang();
        // Dicocokkan dengan isi baris sekarang, bukan dengan catatan saat baris itu dibuat.
        $kunci = null;

        foreach ($baris as $k => $b) {
            if ($b['id_menu'] === $idMenu && $b['opsi'] === $idOpsi && $b['catatan'] === $catatan) {
                $kunci = (string) $k;
                break;
            }
        }

        $kunci ??= bin2hex(random_bytes(6));

        if (! isset($baris[$kunci]) && count($baris) >= self::MAKS_BARIS) {
            $this->tolak('Keranjang sudah penuh. Selesaikan pesanan ini dulu.');
        }

        $baris[$kunci] = [
            'id_menu' => $idMenu,
            'nama_menu' => $menu->nama_menu,
            'opsi' => $idOpsi,
            'catatan' => $catatan,
            'jumlah' => min(self::MAKS_JUMLAH, ($baris[$kunci]['jumlah'] ?? 0) + $jumlah),
            'harga_dilihat' => $cek['harga'],
        ];

        $sesi->simpanKeranjang($baris);
    }

    // Ubah jumlah atau catatan satu baris; yang tidak dikirim dibiarkan.
    /** @param  array{jumlah?: int, catatan?: ?string}  $ubah */
    public function ubah(SesiPelanggan $sesi, string $kunci, array $ubah): void
    {
        $baris = $sesi->keranjang();

        if (! isset($baris[$kunci])) {
            return;
        }

        $baris[$kunci] = array_replace($baris[$kunci], $ubah);
        $sesi->simpanKeranjang($baris);
    }

    // Buang satu baris dari keranjang.
    public function hapus(SesiPelanggan $sesi, string $kunci): void
    {
        $baris = $sesi->keranjang();
        unset($baris[$kunci]);
        $sesi->simpanKeranjang($baris);
    }

    // Dipanggil sesudah harga ditampilkan ke pelanggan (C-03, C-04).
    /** @param  list<array<string, mixed>>  $isi */
    public function tandaiDilihat(SesiPelanggan $sesi, array $isi): void
    {
        $baris = $sesi->keranjang();

        foreach ($isi as $b) {
            if ($b['galat'] === null && isset($baris[$b['kunci']])) {
                $baris[$b['kunci']]['harga_dilihat'] = $b['harga_satuan'];
            }
        }

        $sesi->simpanKeranjang($baris);
    }

    // Galat keranjang tampil di halaman asal.
    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['keranjang' => $pesan]);
    }
}
