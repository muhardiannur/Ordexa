<?php

namespace App\Http\Controllers\Owner;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PosIntegration;
use App\Models\Subscription;
use App\Models\Table;
use App\Models\Tenant;
use App\Services\Report\SalesReport;
use App\Support\Format;
use App\Support\MasaLangganan;
use App\Support\PelacakPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * T-01 Ringkasan Owner di /dashboard setelah setup tuntas (P-06 ada di OnboardingController).
 * Semua angka hanya dari pesanan lunas; daftar dibatasi 5 baris dan tanpa paginasi.
 */
class DashboardController extends Controller
{
    /** Maksimal hal di blok Perlu tindakan. */
    private const MAKS_TINDAKAN = 3;

    private const BARIS = 5;

    /** Pilihan filter periode: kunci => label. */
    public const PERIODE = ['hari' => 'Hari ini', 'kemarin' => 'Kemarin', '7hari' => '7 hari terakhir', '30hari' => '30 hari terakhir'];

    // Judul, batang, dan jarak label grafik pendapatan; selalu mengikuti periode terpilih (T-01 2.1).
    // Hari ini dan Kemarin per jam, 7 dan 30 hari terakhir per hari. Teks judul selain 7 hari tidak digambar di Figma (teks sendiri).
    /** @param array<string, mixed> $ringkasan
     * @return array{judul: string, kosong: string, items: list<array<string, mixed>>, tiap: int} */
    private function grafik(string $periode, array $ringkasan): array
    {
        if (in_array($periode, ['hari', 'kemarin'], true)) {
            // Jam buka umum 08-20; jam di luar itu ikut tampil bila ada penjualan (sama dengan T-09 harian).
            $ada = array_keys(array_filter($ringkasan['per_jam']));
            $awal = min([8, ...$ada]);
            $akhir = max([20, ...$ada]);
            $items = [];

            for ($jam = $awal; $jam <= $akhir; $jam++) {
                $items[] = [
                    'label' => sprintf('%02d', $jam),
                    'value' => $ringkasan['per_jam'][$jam],
                    // Hanya jam yang sedang berjalan hari ini yang disorot; Kemarin tanpa sorotan.
                    'current' => $periode === 'hari' && $jam === (int) now()->format('G'),
                    'detail' => sprintf('Pukul %02d.00 - %02d.59', $jam, $jam),
                ];
            }

            return [
                'judul' => $periode === 'hari' ? 'Pendapatan per jam hari ini' : 'Pendapatan per jam kemarin',
                'kosong' => $periode === 'hari' ? 'Belum ada pendapatan hari ini' : 'Belum ada pendapatan kemarin',
                'items' => $items,
                'tiap' => 2,
            ];
        }

        $terakhir = array_key_last($ringkasan['per_hari']);
        $items = collect($ringkasan['per_hari'])->map(fn (int $nilai, string $tanggal): array => [
            'label' => Carbon::parse($tanggal)->locale('id')->isoFormat($periode === '30hari' ? 'D MMM' : 'ddd'),
            'value' => $nilai,
            // Hari berjalan (batang terakhir) disorot.
            'current' => $tanggal === $terakhir,
            'detail' => Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, ').Format::tanggal(Carbon::parse($tanggal)),
        ])->values()->all();

        return [
            'judul' => $periode === '30hari' ? 'Pendapatan 30 hari terakhir' : 'Pendapatan 7 hari terakhir',
            'kosong' => $periode === '30hari' ? 'Belum ada pendapatan dalam 30 hari terakhir' : 'Belum ada pendapatan dalam 7 hari terakhir',
            'items' => $items,
            'tiap' => $periode === '30hari' ? 5 : 1,
        ];
    }

    // Rentang periode terpilih dan rentang pembandingnya (periode sebelumnya yang sama panjang).
    /** @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon} */
    private function rentangPeriode(string $periode): array
    {
        $hari = ['hari' => 1, 'kemarin' => 1, '7hari' => 7, '30hari' => 30][$periode];
        $akhir = $periode === 'kemarin' ? now()->subDay()->endOfDay() : now()->endOfDay();
        $awal = $akhir->copy()->subDays($hari - 1)->startOfDay();

        return [$awal, $akhir, $awal->copy()->subDays($hari), $awal->copy()->subDay()->endOfDay()];
    }

    public function __invoke(Request $request): View
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        // Periode filter KPI dan menu terlaris (Figma: dropdown "Hari ini" di kanan atas). TBD: pilihan selain "Hari ini" belum digambar, usulan KT-110.
        $periode = array_key_exists($request->query('periode'), self::PERIODE) ? $request->query('periode') : 'hari';
        [$dariP, $sampaiP, $dariLalu, $sampaiLalu] = $this->rentangPeriode($periode);
        $hariIni = SalesReport::ringkasan($dariP, $sampaiP);
        $kemarin = SalesReport::ringkasan($dariLalu, $sampaiLalu);
        $integrasi = PosIntegration::query()->first();
        $langganan = Subscription::terkini();

        // Pesanan lunas hari ini yang sudah sampai ke POS, untuk KPI "Terkirim ke POS".
        $terkirim = SalesReport::pesanan($dariP, $sampaiP)->where('status_sinkron_pos', PosSyncStatus::Berhasil)->count();
        $gagal = SalesReport::pesanan($dariP, $sampaiP)->where('status_sinkron_pos', PosSyncStatus::Gagal)->count();
        // Status sistem selalu menghitung hari ini, apa pun periode terpilih.
        [$dariH, $sampaiH] = SalesReport::rentang('harian', now());
        $terkirimHariIni = SalesReport::pesanan($dariH, $sampaiH)->where('status_sinkron_pos', PosSyncStatus::Berhasil)->count();
        $pesananHariIni = SalesReport::pesanan($dariH, $sampaiH)->count();

        return view('owner.dashboard', [
            'periode' => $periode,
            'pilihanPeriode' => self::PERIODE,
            'namaUsaha' => $tenant->nama_usaha,
            'perluTindakan' => $this->perluTindakan($integrasi, $langganan),
            'kpi' => [
                'pendapatan' => $hariIni['pendapatan'],
                // Persen terhadap kemarin; null bila kemarin tidak ada penjualan.
                'banding_kemarin' => $kemarin['pendapatan'] > 0
                    ? (int) round(($hariIni['pendapatan'] - $kemarin['pendapatan']) / $kemarin['pendapatan'] * 100) : null,
                'pesanan' => $hariIni['pesanan'],
                'rata_rata' => $hariIni['rata_rata'],
                'terkirim' => $terkirim,
                'dari_total' => $hariIni['pesanan'],
                'gagal' => $gagal,
            ],
            'pesananTerbaru' => $this->pesananTerbaru($dariP, $sampaiP),
            'menuTerlaris' => array_slice($hariIni['menu_terlaris'], 0, self::BARIS),
            'menuHabis' => Menu::query()->habis()->count(),
            // Grafik pendapatan mengikuti periode terpilih (per jam atau per hari), memakai ringkasan yang sama dengan KPI.
            'grafik' => $this->grafik($periode, $hariIni),
            'statusSistem' => $this->statusSistem($integrasi, $langganan, $tenant, $terkirimHariIni, $pesananHariIni),
        ]);
    }

    // Hal yang butuh keputusan Owner, urut prioritas, maksimal 3 (T-01 2.2).
    /** @return list<array{kunci: string, jumlah: ?int, tautan: string}> */
    private function perluTindakan(?PosIntegration $integrasi, ?Subscription $langganan): array
    {
        $gagal = Order::query()->where('status_sinkron_pos', PosSyncStatus::Gagal)
            ->whereIn('status_pesanan', [OrderStatus::PesananDiterima, OrderStatus::Selesai, OrderStatus::MenungguPembayaranTunai])->count();
        $belumTerhubung = $integrasi?->status_koneksi !== PosConnectionStatus::Terhubung;
        // Menu tanpa produk POS hanya berarti bila POS sudah terhubung; sebelum itu pesannya "hubungkan POS".
        $tanpaProduk = $belumTerhubung ? 0 : Menu::query()->belumTerpetakan()->count();

        $daftar = [
            $gagal > 0 ? ['kunci' => 'pesanan_gagal', 'jumlah' => $gagal, 'tautan' => route('orders.index', ['tab' => 'gagal'])] : null,
            $belumTerhubung ? ['kunci' => 'pos_terputus', 'jumlah' => null, 'tautan' => route('pos.index')] : null,
            $tanpaProduk > 0 ? ['kunci' => 'menu_tanpa_produk', 'jumlah' => $tanpaProduk, 'tautan' => route('pos.mapping')] : null,
            $langganan !== null && ($langganan->status === SubscriptionStatus::MasaTenggang || MasaLangganan::akanBerakhir($langganan))
                ? ['kunci' => $langganan->status === SubscriptionStatus::MasaTenggang ? 'langganan_tenggang' : 'langganan_akan_berakhir', 'jumlah' => null, 'tautan' => route('subscription.index')]
                : null,
        ];

        return array_slice(array_values(array_filter($daftar)), 0, self::MAKS_TINDAKAN);
    }

    // Lima pesanan lunas terakhir pada periode terpilih, beserta status pesanannya (Pesanan Diterima atau Selesai).
    /** @return list<array<string, mixed>> */
    private function pesananTerbaru(Carbon $dari, Carbon $sampai): array
    {
        return SalesReport::pesanan($dari, $sampai)->with('pembayaran')
            ->withExists(['logSinkron as ditolak' => PelacakPesanan::catatanDitolak(...)])->latest('waktu_dibuat')->latest('id_pesanan')->limit(self::BARIS)->get()
            ->map(fn (Order $p): array => [
                'id_pesanan' => $p->id_pesanan,
                'kode_pesanan' => $p->kode_pesanan,
                'meja' => $p->nomor_meja,
                'total' => $p->total_harga,
                'metode' => ($p->pembayaran->firstWhere('status_pembayaran', PaymentStatus::Dibayar)?->metode ?? PaymentMethod::Tunai)->label(),
                'waktu' => $p->waktu_dibuat,
                // Status pesanan, sama dengan kolom Status di T-02. Lunas tetapi dibatalkan kasir tampil Dibatalkan (KT-46).
                'status' => $p->ditolak ? OrderStatus::Dibatalkan : $p->status_pesanan,
            ])->all();
    }

    // Blok Status sistem: POS dan langganan beserta pemakaian paket.
    /** @return array<string, mixed> */
    private function statusSistem(?PosIntegration $integrasi, ?Subscription $langganan, Tenant $tenant, int $terkirimHariIni, int $pesananHariIni): array
    {
        return [
            'pos' => [
                'status' => ($integrasi?->status_koneksi ?? PosConnectionStatus::BelumTerhubung)->value,
                'terakhir_sinkron' => $integrasi?->terakhir_sinkron,
                'terkirim_hari_ini' => $terkirimHariIni,
                // Penyebut tetap pesanan hari ini, tidak ikut filter periode.
                'pesanan_hari_ini' => $pesananHariIni,
            ],
            'langganan' => $langganan === null ? null : [
                'paket' => $langganan->paket->nama_paket,
                'status' => $langganan->status->value,
                'masa_coba' => $langganan->masa_coba,
                'tanggal_berakhir' => $langganan->tanggal_berakhir,
                'menu' => ['dipakai' => Menu::query()->count(), 'maks' => $langganan->paket->maksMenu()],
                'meja' => ['dipakai' => Table::query()->count(), 'maks' => $langganan->paket->maksMeja()],
            ],
        ];
    }
}
