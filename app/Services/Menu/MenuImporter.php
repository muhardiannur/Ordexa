<?php

namespace App\Services\Menu;

use App\Models\Menu;
use App\Models\MenuPosMapping;
use App\Models\PosProduct;
use App\Support\Format;
use App\Support\KuotaPaket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * MNU-7: buat menu dari produk Pawoon terpilih dan langsung petakan. Membaca cache produk,
 * jadi cache diperbarui dulu saat modal dibuka. Butuh tenant aktif.
 */
class MenuImporter
{
    /** Kategori untuk produk yang tidak punya kategori di Pawoon. TBD: KT-24. */
    public const TANPA_KATEGORI = 'Lainnya';

    // Pengisi foto dan deskripsi dari Pawoon.
    public function __construct(
        private readonly PelengkapMenu $pelengkap,
        private readonly VarianMenu $varian,
    ) {}

    // Isi tabel modal: semua produk yang masih ada beserta alasan bila tidak bisa dipilih.
    /** @return list<array{id_produk_pos: string, nama: string, sku: ?string, kategori: string, harga: int, alasan: ?string}> */
    public function daftar(): array
    {
        $namaManual = $this->namaBelumTerhubung();

        return PosProduct::query()->tersedia()->utama()->with('pemetaan.menu')
            ->withCount(['varian' => fn ($q) => $q->whereNull('hilang_sejak')])->orderBy('nama')->orderBy('id')->get()
            ->map(fn (PosProduct $p): array => [
                'id_produk_pos' => $p->id_produk_pos,
                'nama' => $p->nama,
                'sku' => $p->kodeTampil(),
                'kategori' => $p->nama_kategori ?? self::TANPA_KATEGORI,
                'harga' => $p->harga,
                'alasan' => $this->alasan($p, $namaManual),
            ])->all();
    }

    // Simpan semua pilihan sekaligus; satu saja tidak sah atau melebihi kuota, tidak ada yang dibuat.
    /**
     * @param  list<string>  $idProduk
     * @return int jumlah menu yang dibuat
     */
    public function impor(array $idProduk): int
    {
        $dibuat = DB::transaction(function () use ($idProduk): array {
            KuotaPaket::kunci();

            $produk = PosProduct::query()->tersedia()->utama()->with('pemetaan.menu')
                ->whereIn('id_produk_pos', $idProduk)->orderBy('nama')->orderBy('id')->get();

            // Pesan galat di bawah ini teks sendiri: tidak ada di Figma.
            if ($produk->count() !== count($idProduk)) {
                $this->tolak('Sebagian produk sudah tidak ada di Pawoon. Muat ulang daftar.');
            }

            $namaManual = $this->namaBelumTerhubung();

            foreach ($produk as $p) {
                if (($alasan = $this->alasan($p, $namaManual)) !== null) {
                    $this->tolak("{$p->nama} tidak bisa diimpor. {$alasan}.");
                }
            }

            $sisa = KuotaPaket::sisaMenu();

            if ($sisa !== null && $produk->count() > $sisa) {
                $this->tolak('Pilihan melebihi sisa kuota menu ('.Format::angka($sisa).' menu).');
            }

            // Kategori yang sudah ada dipakai lagi walau beda huruf besar kecil.
            $kategori = Menu::query()->distinct()->pluck('kategori')->keyBy(fn (string $k): string => mb_strtolower($k));

            $dibuat = [];

            foreach ($produk as $p) {
                $nama = mb_substr($p->nama_kategori ?? self::TANPA_KATEGORI, 0, 100);
                $kunci = mb_strtolower($nama);
                $kategori[$kunci] ??= $nama;

                $menu = Menu::query()->create([
                    'nama_menu' => mb_substr($p->nama, 0, 150),
                    'kategori' => $kategori[$kunci],
                    'harga' => $p->harga,
                    'deskripsi' => $p->deskripsi,
                    'tersedia' => true,
                ]);

                MenuPosMapping::query()->create(['id_menu' => $menu->getKey(), 'id_produk_pos' => $p->id_produk_pos]);
                $dibuat[] = (int) $menu->getKey();
            }

            // Produk bervarian mendapat grup pilihannya di transaksi yang sama.
            $this->varian->selaraskan($dibuat);

            return $dibuat;
        });

        // Foto diunduh sesudah menu tersimpan, supaya unduhan yang lambat tidak menahan transaksi.
        $this->pelengkap->lengkapi($dibuat);

        return count($dibuat);
    }

    // Nama menu yang belum terhubung, huruf kecil, untuk mencegah menu kembar.
    /** @return Collection<string, int> */
    private function namaBelumTerhubung(): Collection
    {
        return Menu::query()->belumTerpetakan()->pluck('nama_menu')->map(fn (string $n): string => $this->samakan($n))->flip();
    }

    // Alasan baris tidak bisa dipilih, teks mengikuti Figma. TBD: KT-25 untuk nama kembar.
    private function alasan(PosProduct $produk, Collection $namaManual): ?string
    {
        return match (true) {
            $produk->pemetaan !== null => "Sudah jadi menu: {$produk->pemetaan->menu->nama_menu}",
            $produk->harga <= 0 => 'Harga Rp0 di Pawoon',
            $namaManual->has($this->samakan($produk->nama)) => 'Nama sudah dipakai menu Ordexa',
            default => null,
        };
    }

    // Perbandingan nama tidak peduli huruf besar dan spasi berlebih.
    private function samakan(string $nama): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $nama)));
    }

    // Galat ditampilkan di modal impor.
    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['produk' => $pesan]);
    }
}
