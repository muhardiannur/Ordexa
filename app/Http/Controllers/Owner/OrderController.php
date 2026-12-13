<?php

namespace App\Http\Controllers\Owner;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendOrderToPos;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosIntegration;
use App\Models\Table;
use App\Support\PelacakPesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * T-02 Pesanan (tab, pencarian, filter meja, status POS, rentang tanggal) dan T-03 Detail Pesanan.
 * T-10 Riwayat Pesanan sudah digabung ke T-02 (10 Des 2026). Hanya membaca: tidak ada ubah
 * status, batal, atau tandai dibayar. Aksi satu-satunya: Kirim ulang ke POS untuk baris Gagal Terkirim.
 * Query dibatasi ke tenant aktif oleh global scope.
 */
class OrderController extends Controller
{
    private const PER_HALAMAN = 7;

    private const TAB = ['semua' => 'Semua', 'aktif' => 'Aktif', 'gagal' => 'Gagal Terkirim', 'selesai' => 'Selesai'];

    /** Sesi: patokan waktu penanda baru, dan pesanan yang detailnya sudah dibuka. */
    private const SESI_PATOKAN = 'pesanan.patokan_baru';

    private const SESI_DILIHAT = 'pesanan.dilihat';

    // T-02: daftar pesanan lunas per tab, dengan pencarian dan filter sebelum dipaginasi.
    public function index(Request $request): View|RedirectResponse
    {
        [$tab, $filter] = $this->saringan($request);
        $patokan = $this->patokanBaru($request);

        $data = $this->dataDaftar($request, $tab, $filter, $patokan);

        if ($data['pesanan']->isEmpty() && $data['pesanan']->total() > 0) {
            return redirect()->to($data['pesanan']->url($data['pesanan']->lastPage()));
        }

        return view('owner.orders.index', $data);
    }

    // Pembaruan otomatis T-02 (KT-52): isi daftar yang sedang dibuka (HTML siap pakai) dan jumlah tab, tanpa
    // mengubah penanda baru atau waktu terakhir membuka halaman. Halaman memanggilnya berkala.
    public function updates(Request $request): JsonResponse
    {
        [$tab, $filter] = $this->saringan($request);
        $sesi = $request->session()->get(self::SESI_PATOKAN);
        $data = $this->dataDaftar($request, $tab, $filter, $sesi === null ? null : Carbon::parse($sesi));

        return response()->json([
            'tabs' => collect($data['tabs'])->map(fn (array $t): int => $t['jumlah'])->all(),
            'total' => $data['pesanan']->total(),
            'halaman' => $data['pesanan']->currentPage(),
            'koneksi_gagal' => $data['koneksiGagal'],
            // Tiga bagian yang berubah; toolbar pencarian dan filter tidak ikut diganti supaya isiannya tidak hilang.
            'html' => [
                'banner' => view('owner.orders._banner', $data)->render(),
                'tab' => view('owner.orders._tab', $data)->render(),
                'tabel' => view('owner.orders._tabel', $data)->render(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    // Data yang dipakai halaman T-02 dan pembaruan otomatisnya; satu sumber supaya keduanya selalu sama.
    /**
     * @param  array{q: string, meja: string, pos: string, dari: string, sampai: string}  $filter
     * @return array<string, mixed>
     */
    private function dataDaftar(Request $request, string $tab, array $filter, ?Carbon $patokan): array
    {
        $pesanan = $this->halaman($this->kueri($tab, $filter));
        $dilihat = $request->session()->get(self::SESI_DILIHAT, []);
        $tabs = $this->hitungTab();

        return [
            'pesanan' => $pesanan->through(fn (Order $p): array => $this->baris($p) + ['baru' => $this->baru($p, $patokan, $dilihat)]),
            'tab' => $tab,
            // Angka tab menghitung semuanya, tidak ikut pencarian dan filter.
            'tabs' => $tabs,
            'filter' => $filter,
            'daftarMeja' => Table::query()->orderBy('id_meja')->pluck('nomor_meja'),
            // Aktif bila Kirim ulang akan langsung gagal karena kredensial; halaman menyarankan T-04.
            'koneksiGagal' => $this->koneksiGagal(),
            'bannerGagal' => $this->bannerGagal($tabs['gagal']['jumlah']),
            'adaPesanan' => $tabs['semua']['jumlah'] > 0 || $tabs['gagal']['jumlah'] > 0,
        ];
    }

    // Kirim ulang ke POS untuk baris Gagal Terkirim: satu percobaan, tanpa ulangan otomatis (POS-9).
    // Baris diambil dulu (Mengirim…) supaya klik ganda tidak mengirim dua kali, lalu dikirim saat itu juga
    // supaya toast bisa langsung menyebut hasilnya.
    public function resend(Request $request, int $pesanan): RedirectResponse
    {
        $order = Order::query()->whereKey($pesanan)
            ->where(fn (Builder $q) => $q->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai])
                ->orWhere(fn (Builder $atau) => $atau->where('status_pesanan', OrderStatus::MenungguPembayaranTunai)))
            ->firstOrFail();

        $kembali = redirect()->route('orders.index', array_filter(['tab' => $request->input('tab')]));
        $integrasi = PosIntegration::query()->first();

        // Tanpa koneksi POS tidak ada yang bisa dikirim; penyebab terbaiknya diperbaiki di T-04.
        if (! in_array($integrasi?->status_koneksi, [PosConnectionStatus::Terhubung, PosConnectionStatus::Gagal], true)) {
            // teks sendiri: tidak ada di Figma
            return $kembali->with('toast', ['variant' => 'error', 'message' => 'POS belum terhubung. Hubungkan dulu di Pengaturan POS Kasir, lalu kirim ulang.']);
        }

        // Hanya yang benar-benar Gagal yang diambil; permintaan kedua untuk pesanan yang sama tidak mengirim lagi.
        $diambil = Order::query()->whereKey($order->getKey())->where('status_sinkron_pos', PosSyncStatus::Gagal)
            ->whereNull('id_pesanan_pos')->update(['status_sinkron_pos' => PosSyncStatus::Mengirim]);

        if ($diambil === 0) {
            // teks sendiri: tidak ada di Figma
            return $kembali->with('toast', ['variant' => 'info', 'message' => "{$order->kode_pesanan} tidak perlu dikirim ulang."]);
        }

        SendOrderToPos::dispatchSync((int) $order->id_tenant, (int) $order->getKey(), true);

        if ($order->fresh()->status_sinkron_pos === PosSyncStatus::Berhasil) {
            return $kembali->with('toast', ['variant' => 'success', 'message' => "{$order->kode_pesanan} berhasil dikirim ke POS"]);
        }

        // teks sendiri: tidak ada di Figma
        return $kembali->with('toast', ['variant' => 'error', 'message' => "{$order->kode_pesanan} masih gagal dikirim ke POS. Periksa koneksi di Pengaturan POS Kasir atau input manual di kasir."]);
    }

    // T-03: hanya baca. Pesanan yang belum lunas atau dibatalkan tidak bisa dibuka Owner.
    public function show(Request $request, int $pesanan): View
    {
        $order = Order::query()->whereKey($pesanan)
            ->where(fn (Builder $q) => $q->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai])
                ->orWhere(fn (Builder $atau) => $this->tunaiGagal($atau)))
            ->with('item', 'pembayaran')->withExists(['logSinkron as ditolak' => PelacakPesanan::catatanDitolak(...)])->firstOrFail();

        $request->session()->put(self::SESI_DILIHAT, array_values(array_unique([...$request->session()->get(self::SESI_DILIHAT, []), $order->id_pesanan])));

        // Halaman di belakang panel adalah daftar T-02 dengan tab dan filter yang sama seperti sebelum panel dibuka.
        [$tab, $filter] = $this->saringan($request);
        $sesi = $request->session()->get(self::SESI_PATOKAN);
        $daftar = $this->dataDaftar($request, $tab, $filter, $sesi === null ? null : Carbon::parse($sesi));

        return view('owner.orders.detail', $daftar + [
            'detail' => $this->baris($order) + [
                'email' => $order->email_customer,
                'catatan' => $order->catatan,
                'id_pesanan_pos' => $order->id_pesanan_pos,
                'items' => $order->item,
            ],
            // Menutup panel kembali ke daftar yang sama (tab dan filter terbawa).
            'tutup' => route('orders.index', array_filter(['tab' => $tab === 'semua' ? null : $tab] + $filter)),
        ]);
    }

    // Tab, pencarian, dan filter dari URL; isian yang bukan teks dianggap kosong.
    /** @return array{0: string, 1: array{q: string, meja: string, pos: string, dari: string, sampai: string}} */
    private function saringan(Request $request): array
    {
        $tab = $request->query('tab');
        $tab = is_string($tab) && isset(self::TAB[$tab]) ? $tab : 'semua';

        // Rentang tanggal pesanan dibuat (Y-m-d); tanggal yang tidak valid dianggap kosong.
        $dari = $this->tanggal($request, 'dari')?->format('Y-m-d') ?? '';
        $sampai = $this->tanggal($request, 'sampai')?->format('Y-m-d') ?? '';

        // Rentang terbalik (misalnya lewat URL) ditukar, supaya tidak menghasilkan daftar kosong.
        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$tab, [
            'q' => $this->teks($request, 'q'),
            'meja' => $this->teks($request, 'meja'),
            'pos' => in_array($pos = $request->query('pos'), ['berhasil', 'gagal'], true) ? $pos : '',
            'dari' => $dari,
            'sampai' => $sampai,
        ]];
    }

    // Query T-02 untuk satu tab dengan pencarian dan filter; belum dipaginasi.
    /** @param  array{q: string, meja: string, pos: string, dari: string, sampai: string}  $filter */
    private function kueri(string $tab, array $filter): Builder
    {
        return $this->cari($this->tab($tab), $filter['q'])
            ->when($filter['meja'] !== '', fn (Builder $q) => $q->where('nomor_meja', $filter['meja']))
            ->when($filter['pos'] !== '', fn (Builder $q) => $q->where('status_sinkron_pos', $filter['pos']))
            ->when($filter['dari'] !== '', fn (Builder $q) => $q->where('waktu_dibuat', '>=', Carbon::parse($filter['dari'])->startOfDay()))
            ->when($filter['sampai'] !== '', fn (Builder $q) => $q->where('waktu_dibuat', '<=', Carbon::parse($filter['sampai'])->endOfDay()));
    }

    // Jumlah tiap tab (tidak ikut pencarian dan filter).
    /** @return array<string, array{label: string, jumlah: int}> */
    private function hitungTab(): array
    {
        return collect(self::TAB)->map(fn (string $label, string $kunci): array => [
            'label' => $label,
            'jumlah' => $this->tab($kunci)->count(),
        ])->all();
    }

    // Lunas sesudah terakhir kali daftar dibuka, dan detailnya belum dibuka.
    /** @param  list<int>  $dilihat */
    private function baru(Order $p, ?Carbon $patokan, array $dilihat): bool
    {
        return $patokan !== null && ! in_array($p->id_pesanan, $dilihat, true)
            && ($this->dibayar($p)?->updated_at?->gt($patokan) ?? false);
    }

    // B-03: ada pesanan Gagal Terkirim. Hilang sendiri saat tidak ada lagi, tidak bisa ditutup.
    /** @return array<string, mixed>|null */
    private function bannerGagal(int $jumlah): ?array
    {
        return $jumlah > 0 ? [
            'jenis' => 'error',
            'message' => "{$jumlah} pesanan gagal terkirim ke POS setelah beberapa kali percobaan otomatis. Kirim ulang atau input manual di kasir.",
            'actionLabel' => 'Lihat pesanan',
            'actionHref' => route('orders.index', ['tab' => 'gagal']),
        ] : null;
    }

    // Koneksi POS sedang Gagal (kredensial ditolak): kirim ulang akan ditolak sampai T-04 diperbaiki.
    private function koneksiGagal(): bool
    {
        return PosIntegration::query()->first()?->status_koneksi === PosConnectionStatus::Gagal;
    }

    // Baris T-02 dalam bentuk yang aman untuk JSON.
    /**
     * @param  array<string, mixed>  $baris
     * @return array<string, mixed>
     */
    private function barisJson(array $baris): array
    {
        return [
            'id_pesanan' => $baris['id_pesanan'],
            'kode_pesanan' => $baris['kode_pesanan'],
            'waktu' => $baris['waktu']->toIso8601String(),
            'meja' => $baris['meja'],
            'ringkasan_item' => $baris['ringkasan_item'],
            'total' => $baris['total'],
            'metode' => $baris['metode'],
            'lunas' => $baris['lunas'],
            'status' => ['nilai' => $baris['status']->value, 'label' => $baris['status']->label(), 'warna' => $baris['status']->color()],
            'sinkron' => $baris['sinkron'] === null ? null : ['nilai' => $baris['sinkron']->value, 'label' => $baris['sinkron']->label()],
            'gagal' => $baris['gagal'],
            'baru' => $baris['baru'],
        ];
    }

    // Isi tiap tab. Tunai yang gagal terkirim hanya ikut di tab Gagal Terkirim (KT-105).
    private function tab(string $tab): Builder
    {
        $lunas = [OrderStatus::PesananDiterima, OrderStatus::Selesai];

        return match ($tab) {
            // KT-46: yang dibatalkan kasir tidak sedang dikerjakan siapa pun, jadi tidak dihitung aktif.
            'aktif' => Order::query()->where('status_pesanan', OrderStatus::PesananDiterima)
                ->whereDoesntHave('logSinkron', PelacakPesanan::catatanDitolak(...)),
            'selesai' => Order::query()->where('status_pesanan', OrderStatus::Selesai),
            'gagal' => Order::query()->where('status_sinkron_pos', PosSyncStatus::Gagal)
                ->whereIn('status_pesanan', [...$lunas, OrderStatus::MenungguPembayaranTunai]),
            default => Order::query()->whereIn('status_pesanan', $lunas),
        };
    }

    private function tunaiGagal(Builder $q): Builder
    {
        return $q->where('status_pesanan', OrderStatus::MenungguPembayaranTunai)->where('status_sinkron_pos', PosSyncStatus::Gagal);
    }

    // Pencarian kode pesanan; karakter % dan _ dianggap huruf biasa.
    private function cari(Builder $query, string $q): Builder
    {
        $pola = '%'.mb_strtolower(strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_'])).'%';

        return $query->when($q !== '', fn (Builder $b) => $b->whereRaw("lower(kode_pesanan) like ? escape '!'", [$pola]));
    }

    // Terbaru di atas.
    private function halaman(Builder $query): LengthAwarePaginator
    {
        return $query->with('item', 'pembayaran')->withExists(['logSinkron as ditolak' => PelacakPesanan::catatanDitolak(...)])->latest('waktu_dibuat')->latest('id_pesanan')
            ->paginate(self::PER_HALAMAN)->withQueryString();
    }

    // Satu baris tabel T-02 dan T-10.
    /** @return array<string, mixed> */
    private function baris(Order $p): array
    {
        $dibayar = $this->dibayar($p);

        return [
            'id_pesanan' => $p->id_pesanan,
            'kode_pesanan' => $p->kode_pesanan,
            'waktu' => $p->waktu_dibuat,
            'meja' => $p->nomor_meja,
            'jumlah_item' => (int) $p->item->sum('jumlah'),
            'ringkasan_item' => $p->item->map(fn ($i): string => "{$i->jumlah}× {$i->nama_menu}")->implode(', '),
            'total' => $p->total_harga,
            'metode' => ($dibayar?->metode ?? PaymentMethod::Tunai)->label(),
            'lunas' => $dibayar !== null,
            'status' => $p->status_pesanan,
            // KT-46: lunas tetapi dibatalkan kasir, badge-nya Dibatalkan.
            'ditolak' => (bool) $p->ditolak,
            // null selama belum pernah dikirim ke POS (Sprint 4).
            'sinkron' => $p->status_sinkron_pos,
            'gagal' => $p->status_sinkron_pos === PosSyncStatus::Gagal,
        ];
    }

    // Pembayaran yang berhasil, dari relasi yang sudah dimuat.
    private function dibayar(Order $p): ?Payment
    {
        return $p->pembayaran->firstWhere('status_pembayaran', PaymentStatus::Dibayar);
    }

    // Patokan penanda baru diambil saat T-02 dibuka dari awal; pindah tab, filter, dan halaman memakainya terus.
    private function patokanBaru(Request $request): ?Carbon
    {
        $user = $request->user();

        if ($request->query() === [] || ! $request->session()->has(self::SESI_PATOKAN)) {
            $request->session()->put(self::SESI_PATOKAN, $user->terakhir_buka_pesanan?->toDateTimeString());
            $request->session()->forget(self::SESI_DILIHAT);
        }

        $user->forceFill(['terakhir_buka_pesanan' => now()])->saveQuietly();
        $patokan = $request->session()->get(self::SESI_PATOKAN);

        return $patokan === null ? null : Carbon::parse($patokan);
    }

    // Isian URL yang bukan teks dianggap kosong.
    private function teks(Request $request, string $nama): string
    {
        $nilai = $request->query($nama);

        return is_string($nilai) ? trim($nilai) : '';
    }

    private function tanggal(Request $request, string $nama): ?Carbon
    {
        $nilai = $this->teks($request, $nama);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) ? rescue(fn () => Carbon::createFromFormat('!Y-m-d', $nilai), null, false) : null;
    }
}
