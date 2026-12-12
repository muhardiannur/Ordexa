<?php

namespace App\Services\Report;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Hitungan penjualan T-09 dan T-01. Hanya pesanan lunas (Pesanan Diterima dan Selesai), jadi tunai yang
 * belum dikonfirmasi kasir, pesanan dibatalkan, dan tunai gagal kirim tidak ikut. Waktu pesanan memakai
 * waktu_dibuat dalam zona waktu aplikasi (Asia/Jakarta). TBD: ringkasan-laporan, dasar waktu laporan.
 */
final class SalesReport
{
    public const PERIODE = ['harian', 'mingguan', 'bulanan'];

    /** Jumlah baris menu terlaris dan penjualan per kategori [Usulan]. */
    // Nama kelompok untuk item yang kategorinya tidak bisa ditentukan.
    public const LAINNYA = 'Lainnya';

    public const TERATAS = 5;

    // Pesanan lunas. Dasar semua angka penjualan.
    public static function lunas(): Builder
    {
        return Order::query()->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai]);
    }

    // Awal dan akhir periode yang memuat tanggal itu; minggu dimulai Senin.
    /** @return array{0: Carbon, 1: Carbon} */
    public static function rentang(string $periode, Carbon $tanggal): array
    {
        $t = $tanggal->copy();

        return match ($periode) {
            'mingguan' => [$t->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(), $t->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay()],
            'bulanan' => [$t->copy()->startOfMonth(), $t->copy()->endOfMonth()],
            default => [$t->copy()->startOfDay(), $t->copy()->endOfDay()],
        };
    }

    // Tujuh hari terakhir termasuk hari ini, untuk grafik T-01.
    /** @return array{0: Carbon, 1: Carbon} */
    public static function rentang7Hari(): array
    {
        return [now()->subDays(6)->startOfDay(), now()->endOfDay()];
    }

    // Pesanan lunas dalam rentang waktu.
    public static function pesanan(Carbon $dari, Carbon $sampai): Builder
    {
        return self::lunas()->whereBetween('waktu_dibuat', [$dari, $sampai]);
    }

    /**
     * Ringkasan satu rentang: angka utama, pendapatan per hari, menu terlaris, dan penjualan per kategori.
     *
     * @return array{
     *     pesanan: int, pendapatan: int, rata_rata: int, item_terjual: int, qris: int, tunai: int,
     *     per_hari: array<string, int>, per_jam: array<int, int>, menu_terlaris: list<array{nama: string, jumlah: int, pendapatan: int}>,
     *     kategori: list<array{nama: string, jumlah: int, pendapatan: int}>
     * }
     */
    public static function ringkasan(Carbon $dari, Carbon $sampai): array
    {
        $pesanan = self::pesanan($dari, $sampai)->with(['item', 'pembayaran'])->get(['id_pesanan', 'total_harga', 'waktu_dibuat']);

        $perHari = [];

        // Setiap hari dalam rentang tampil, termasuk yang tanpa penjualan, supaya grafik tidak bolong.
        for ($hari = $dari->copy()->startOfDay(); $hari->lte($sampai); $hari->addDay()) {
            $perHari[$hari->toDateString()] = 0;
        }

        $qris = $tunai = 0;
        $baris = collect();
        // Pendapatan per jam (0-23) untuk grafik laporan harian.
        $perJam = array_fill(0, 24, 0);

        foreach ($pesanan as $p) {
            $perHari[$p->waktu_dibuat->toDateString()] = ($perHari[$p->waktu_dibuat->toDateString()] ?? 0) + $p->total_harga;
            $perJam[(int) $p->waktu_dibuat->format('G')] += $p->total_harga;
            $metode = $p->pembayaran->firstWhere('status_pembayaran', PaymentStatus::Dibayar)?->metode ?? PaymentMethod::Tunai;
            $metode === PaymentMethod::Qris ? $qris++ : $tunai++;
            $baris = $baris->concat($p->item);
        }

        $pendapatan = (int) $pesanan->sum('total_harga');

        // Kategori tiap menu; menu yang sudah dihapus atau tanpa kategori masuk "Lainnya".
        $peta = Menu::query()->whereIn('id_menu', $baris->pluck('id_menu')->filter()->unique())->pluck('kategori', 'id_menu')->all();

        return [
            'pesanan' => $pesanan->count(),
            'pendapatan' => $pendapatan,
            'rata_rata' => $pesanan->isEmpty() ? 0 : (int) round($pendapatan / $pesanan->count()),
            'item_terjual' => (int) $baris->sum('jumlah'),
            'qris' => $qris,
            'tunai' => $tunai,
            'per_hari' => $perHari,
            'per_jam' => $perJam,
            'menu_terlaris' => self::kelompok($baris, fn (OrderItem $i): string => $i->nama_menu, self::TERATAS),
            // Semua kategori dikembalikan; halaman menampilkan 5 teratas dan sisanya di panel "Lihat semua".
            'kategori' => self::denganPersen(self::kelompok($baris, fn (OrderItem $i): string => ($peta[$i->id_menu] ?? '') !== '' ? (string) $peta[$i->id_menu] : self::LAINNYA), $pendapatan),
        ];
    }

    // Menu terlaris pada rentang, dipakai juga oleh T-01 (hari ini).
    /** @return list<array{nama: string, jumlah: int, pendapatan: int}> */
    public static function menuTerlaris(Carbon $dari, Carbon $sampai, int $batas = self::TERATAS): array
    {
        $item = self::pesanan($dari, $sampai)->with('item')->get(['id_pesanan'])->flatMap->item;

        return self::kelompok($item, fn (OrderItem $i): string => $i->nama_menu, $batas);
    }

    // Jumlah dan pendapatan per kelompok, terbesar dulu; $batas null berarti semua baris.
    /** @return list<array{nama: string, jumlah: int, pendapatan: int}> */
    private static function kelompok($item, callable $kunci, ?int $batas = null): array
    {
        return $item->groupBy($kunci)
            ->map(fn ($grup, string $nama): array => [
                'nama' => $nama,
                'jumlah' => (int) $grup->sum('jumlah'),
                'pendapatan' => (int) $grup->sum(fn (OrderItem $i): int => $i->jumlah * $i->harga_satuan),
            ])
            ->sortBy([['jumlah', 'desc'], ['pendapatan', 'desc'], ['nama', 'asc']])
            ->when($batas !== null, fn ($k) => $k->take($batas))->values()->all();
    }

    // Porsi pendapatan per kelompok dalam persen bulat; metode sisa terbesar supaya totalnya tepat 100.
    /**
     * @param  list<array{nama: string, jumlah: int, pendapatan: int}>  $daftar
     * @return list<array{nama: string, jumlah: int, pendapatan: int, persen: int}>
     */
    private static function denganPersen(array $daftar, int $total): array
    {
        if ($total <= 0) {
            return array_map(fn (array $d): array => $d + ['persen' => 0], $daftar);
        }

        $lantai = $sisa = [];

        foreach ($daftar as $i => $d) {
            $tepat = $d['pendapatan'] / $total * 100;
            $lantai[$i] = (int) floor($tepat);
            $sisa[$i] = $tepat - $lantai[$i];
        }

        // Kekurangan dibagikan satu-satu ke kelompok dengan sisa pecahan terbesar.
        arsort($sisa);

        foreach (array_slice(array_keys($sisa), 0, max(0, 100 - array_sum($lantai))) as $i) {
            $lantai[$i]++;
        }

        return array_map(fn (array $d, int $i): array => $d + ['persen' => $lantai[$i]], $daftar, array_keys($daftar));
    }
}
