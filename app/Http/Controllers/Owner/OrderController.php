<?php

namespace App\Http\Controllers\Owner;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosSyncStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Table;
use App\Support\PelacakPesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * T-02 Pesanan Masuk, T-03 Detail Pesanan, T-10 Riwayat Pesanan. Hanya membaca: tidak ada ubah
 * status, batal, atau tandai dibayar. Kirim ulang ke POS dan ekspor menyusul di Sprint 4.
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
        $tab = $request->query('tab');
        $tab = is_string($tab) && isset(self::TAB[$tab]) ? $tab : 'semua';
        $filter = [
            'q' => $this->teks($request, 'q'),
            'meja' => $this->teks($request, 'meja'),
            'pos' => in_array($pos = $request->query('pos'), ['berhasil', 'gagal'], true) ? $pos : '',
        ];
        $patokan = $this->patokanBaru($request);

        $pesanan = $this->cari($this->tab($tab), $filter['q'])
            ->when($filter['meja'] !== '', fn (Builder $q) => $q->where('nomor_meja', $filter['meja']))
            ->when($filter['pos'] !== '', fn (Builder $q) => $q->where('status_sinkron_pos', $filter['pos']));
        $pesanan = $this->halaman($pesanan);

        if ($pesanan->isEmpty() && $pesanan->total() > 0) {
            return redirect()->to($pesanan->url($pesanan->lastPage()));
        }

        $dilihat = $request->session()->get(self::SESI_DILIHAT, []);

        return view('owner.orders.index', [
            'pesanan' => $pesanan->through(fn (Order $p): array => $this->baris($p) + [
                // Lunas sesudah terakhir kali daftar dibuka, dan detailnya belum dibuka.
                'baru' => $patokan !== null && ! in_array($p->id_pesanan, $dilihat, true)
                    && ($this->dibayar($p)?->updated_at?->gt($patokan) ?? false),
            ]),
            'tab' => $tab,
            // Angka tab menghitung semuanya, tidak ikut pencarian dan filter.
            'tabs' => collect(self::TAB)->map(fn (string $label, string $kunci): array => [
                'label' => $label,
                'jumlah' => $this->tab($kunci)->count(),
            ])->all(),
            'filter' => $filter,
            'daftarMeja' => Table::query()->orderBy('id_meja')->pluck('nomor_meja'),
        ]);
    }

    // T-03: hanya baca. Pesanan yang belum lunas atau dibatalkan tidak bisa dibuka Owner.
    public function show(Request $request, int $pesanan): View
    {
        $order = Order::query()->whereKey($pesanan)
            ->where(fn (Builder $q) => $q->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai])
                ->orWhere(fn (Builder $atau) => $this->tunaiGagal($atau)))
            ->with('item', 'pembayaran')->firstOrFail();

        $request->session()->put(self::SESI_DILIHAT, array_values(array_unique([...$request->session()->get(self::SESI_DILIHAT, []), $order->id_pesanan])));
        $pelacak = PelacakPesanan::data($order);

        return view('owner.orders.detail', [
            'pesanan' => $this->baris($order) + [
                'email' => $order->email_customer,
                'catatan' => $order->catatan,
                'id_pesanan_pos' => $order->id_pesanan_pos,
                'items' => $order->item,
                // Riwayat status: kapan lunas dan kapan diterima POS.
                'riwayat' => array_values(array_filter([
                    $pelacak['langkah'][1]['waktu'] ? ['label' => 'Pesanan Diterima', 'waktu' => $pelacak['langkah'][1]['waktu']] : null,
                    $pelacak['langkah'][2]['waktu'] ? ['label' => 'Terkirim ke POS', 'waktu' => $pelacak['langkah'][2]['waktu']] : null,
                ])),
            ],
        ]);
    }

    // T-10: semua pesanan lunas dengan rentang tanggal dan pencarian.
    public function history(Request $request): View|RedirectResponse
    {
        $dari = $this->tanggal($request, 'dari');
        $sampai = $this->tanggal($request, 'sampai');
        $q = $this->teks($request, 'q');

        $pesanan = $this->cari($this->tab('semua'), $q)
            ->when($dari, fn (Builder $b, Carbon $t) => $b->where('waktu_dibuat', '>=', $t->startOfDay()))
            ->when($sampai, fn (Builder $b, Carbon $t) => $b->where('waktu_dibuat', '<=', $t->endOfDay()));
        $pesanan = $this->halaman($pesanan);

        if ($pesanan->isEmpty() && $pesanan->total() > 0) {
            return redirect()->to($pesanan->url($pesanan->lastPage()));
        }

        return view('owner.orders.history', [
            'pesanan' => $pesanan->through(fn (Order $p): array => $this->baris($p)),
            'filter' => ['q' => $q, 'dari' => $dari?->format('Y-m-d'), 'sampai' => $sampai?->format('Y-m-d')],
            'adaRiwayat' => $this->tab('semua')->exists(),
        ]);
    }

    // Isi tiap tab. Tunai yang gagal terkirim hanya ikut di tab Gagal Terkirim (KT-105).
    private function tab(string $tab): Builder
    {
        $lunas = [OrderStatus::PesananDiterima, OrderStatus::Selesai];

        return match ($tab) {
            'aktif' => Order::query()->where('status_pesanan', OrderStatus::PesananDiterima),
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
        return $query->with('item', 'pembayaran')->latest('waktu_dibuat')->latest('id_pesanan')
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
