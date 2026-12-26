<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use App\Services\Order\DaftarMenu;
use App\Services\Order\Keranjang;
use App\Services\Order\PembayaranPesanan;
use App\Services\Order\PenandaHalaman;
use App\Support\Format;
use App\Support\JamOperasional;
use App\Support\PelacakPesanan;
use App\Support\StatusToko;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** C-01 Menu, C-02 Detail Item, C-10 Halaman Error. */
class MenuController extends CustomerController
{
    public function __construct(
        private readonly DaftarMenu $menu,
        private readonly Keranjang $keranjang,
        private readonly PembayaranPesanan $pembayaran,
        private readonly PenandaHalaman $penanda,
    ) {}

    // Tujuan QR meja.
    public function show(Request $request, string $tenant, string $kodeMeja): Response
    {
        $toko = $this->tenant($request);
        $meja = Table::query()->where('kode_qr', $kodeMeja)->first();

        if ($meja === null) {
            return response()->view('customer.error', ['jenis' => 'qr'], 404);
        }

        $kendala = StatusToko::kendala($toko);

        if ($kendala !== null) {
            return response()->view('customer.error', [
                'jenis' => $kendala['jenis'],
                'namaUsaha' => $toko->nama_usaha,
                'bukaLagi' => $kendala['buka_lagi'],
            ]);
        }

        // Meja diingat sampai pesanan dibuat.
        $sesi = $this->sesi($request);
        $sesi->pilihMeja($meja->getKey());

        // Isi keranjang dikelompokkan per menu untuk stepper di baris menu.
        $isi = $this->keranjang->isi($sesi);
        $diKeranjang = collect($isi)->groupBy('id_menu');
        $tutup = JamOperasional::tutupPada($toko->jam_operasional, now());

        $daftar = $this->menu->semua();
        $pesananAktif = $this->pesananAktif($request);

        return response()->view('customer.menu', [
            'versi' => $this->versiMenu($request, $daftar, $pesananAktif),
            'urlVersi' => route('customer.menu.version', $toko->slug, false),
            'tenant' => $toko,
            'meja' => $meja,
            'logoUrl' => $toko->logo === null ? null : asset('storage/'.$toko->logo),
            'bukaHingga' => $tutup === null ? null : Format::jam($tutup),
            'kategori' => $daftar->map(fn (Menu $m): array => $this->kartu($m, $diKeranjang->get($m->getKey())))->groupBy('kategori'),
            'keranjang' => $this->keranjang->ringkasan($sesi, $isi),
            'pesananAktif' => $pesananAktif,
            'urlRiwayat' => route('customer.history', $toko->slug),
        ]);
    }

    // Sidik terkini untuk halaman yang sedang terbuka (C-01, atau C-03 dan C-04). Pawoon tidak dipanggil dari sini.
    public function version(Request $request): JsonResponse
    {
        $toko = $this->tenant($request);
        $versi = $request->query('untuk') === 'keranjang'
            ? $this->penanda->keranjang($toko, $this->keranjang->isi($this->sesi($request)))
            : $this->versiMenu($request, $this->menu->semua(), $this->pesananAktif($request));

        return response()->json(['versi' => $versi])->header('Cache-Control', 'no-store');
    }

    // Sidik C-01: isi menu ditambah status pesanan di banner B-09. Waktu "sekian menit lalu" sengaja tidak ikut.
    /**
     * @param  Collection<int, Menu>  $daftar
     * @param  list<array<string, mixed>>  $pesananAktif
     */
    private function versiMenu(Request $request, Collection $daftar, array $pesananAktif): string
    {
        $status = array_map(fn (array $p): array => [$p['kode'], $p['label'], $p['warna']], $pesananAktif);

        return md5($this->penanda->menu($this->tenant($request), $daftar).json_encode($status));
    }

    // Data satu menu untuk baris C-01 dan bottom sheet C-02.
    /** @return array<string, mixed> */
    private function kartu(Menu $m, ?Collection $baris): array
    {
        return [
            // Kunci baris hanya diberikan bila menu ini tepat satu baris, supaya stepper tahu baris mana yang diubah.
            'di_keranjang' => (int) $baris?->sum('jumlah'),
            'kunci_baris' => $baris?->count() === 1 ? $baris->first()['kunci'] : null,
            // Sisa stok di POS untuk membatasi tombol tambah; null bila stok tidak membatasi (KT-117).
            'stok' => $m->sisaStok(),
            'id_menu' => $m->getKey(),
            'nama_menu' => $m->nama_menu,
            'kategori' => $m->kategori,
            'deskripsi' => $m->deskripsi,
            'harga' => $m->harga,
            'foto_url' => $m->foto === null ? null : asset('storage/'.$m->foto),
            'tersedia' => $this->menu->bisaDipesan($m),
            'grup' => $m->grupOpsi->map(fn ($g): array => [
                'id_grup' => $g->getKey(),
                'nama_grup' => $g->nama_grup,
                'wajib' => $g->wajib,
            ] + $this->menu->batas($g) + [
                'opsi' => $this->menu->opsiDijual($g)->map(fn ($o): array => [
                    'id_opsi' => $o->getKey(),
                    'nama_opsi' => $o->nama_opsi,
                    'tambahan_harga' => $o->tambahan_harga,
                ])->all(),
            ])->filter(fn (array $g): bool => $g['opsi'] !== [])->values()->all(),
        ];
    }

    // B-09: pesanan terbaru dari perangkat ini yang belum Selesai atau Dibatalkan.
    // KT-122: pesanan Diterima hanya tampil di banner beberapa menit (config ordexa.banner_diterima_menit) sejak dibayar,
    // supaya banner tidak menempel selama kasir belum menutup transaksi di POS. Status lain tidak dibatasi.
    // KT-46: yang dibatalkan kasir punya batas sendiri, dihitung sejak dibatalkan.
    private function bannerLewat(Order $pesanan): bool
    {
        if ($pesanan->status_pesanan !== OrderStatus::PesananDiterima) {
            return false;
        }

        $ditolak = PelacakPesanan::waktuDitolak($pesanan);

        if ($ditolak !== null) {
            return $ditolak->diffInMinutes(now(), false) >= (int) config('ordexa.banner_ditolak_menit');
        }

        $dibayar = $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)->latest('id_pembayaran')->first();
        $sejak = $dibayar?->waktu_bayar ?? $pesanan->waktu_dibuat;

        return $sejak->diffInMinutes(now(), false) >= (int) config('ordexa.banner_diterima_menit');
    }

    // B-09: semua pesanan yang masih berjalan. Yang belum dibayar di atas karena butuh tindakan,
    // supaya tidak tenggelam oleh pesanan yang lebih baru (KT-125).
    /** @return list<array{kode: string, lalu: string, label: string, warna: string, detail: string, total: int, url: string}> */
    private function pesananAktif(Request $request): array
    {
        return Order::query()->whereKey($this->sesi($request)->pesanan())
            ->whereNotIn('status_pesanan', [OrderStatus::Selesai, OrderStatus::Dibatalkan])
            ->latest('id_pesanan')->get()
            // Yang sudah lewat batas bayar dibatalkan dulu supaya tidak tampil sebagai aktif.
            ->filter(fn (Order $p): bool => ! $this->pembayaran->batalkanBilaLewat($p) && ! $this->bannerLewat($p))
            ->sortBy(fn (Order $p): int => $this->caraBayar($p) === null ? 1 : 0)
            ->map(function (Order $p) use ($request): array {
                $lalu = Format::selisihLalu($p->waktu_dibuat);
                $cara = $this->caraBayar($p);
                $label = PelacakPesanan::label($p);

                return [
                    'kode' => $p->kode_pesanan,
                    'lalu' => $lalu,
                    'label' => $label,
                    'warna' => $cara !== null ? 'warning' : ($label === 'Tidak Bisa Diproses' ? 'error' : 'info'),
                    'detail' => $cara === null ? $lalu : $cara.' · '.$lalu,
                    'total' => $p->total_harga,
                    'url' => route('customer.order.status', [$this->tenant($request)->slug, $p->kode_pesanan]),
                ];
            })->values()->all();
    }

    // Cara bayar pesanan yang belum dibayar; null bila sudah lunas.
    private function caraBayar(Order $pesanan): ?string
    {
        return match ($pesanan->status_pesanan) {
            OrderStatus::MenungguPembayaranTunai => 'Bayar di kasir',
            OrderStatus::MenungguPembayaran => 'QRIS',
            default => null,
        };
    }
}
