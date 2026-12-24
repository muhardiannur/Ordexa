<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\Order\PembayaranPesanan;
use App\Support\AksesPesanan;
use App\Support\Format;
use App\Support\PelacakPesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** C-07 Status Pesanan dan endpoint yang dipanggil berkala oleh halamannya. TBD: KT-52. */
class OrderStatusController extends CustomerController
{
    /** Lama "Pembayaran Berhasil" tampil sebelum langkah sesudahnya, supaya perpindahannya terlihat. */
    private const JEDA_BERHASIL = 5;

    /** Tunai lunas dan Selesai tercatat bersamaan, jadi jedanya cukup sebentar. */
    private const JEDA_BERHASIL_TUNAI = 2;

    public function __construct(private readonly PembayaranPesanan $pembayaran) {}

    public function show(Request $request, string $tenant, string $kode): View
    {
        $pesanan = $this->pesanan($request, $kode)->load('item', 'meja');
        $pelacak = $this->tahan($request, $pesanan, PelacakPesanan::data($pesanan));

        return view('customer.order-status', [
            'tenant' => $this->tenant($request),
            'order' => $pesanan,
            'pelacak' => $pelacak,
            'jumlahItem' => (int) $pesanan->item->sum('jumlah'),
            'statusUrl' => route('customer.order.poll', [$tenant, $kode], absolute: false),
            // Tombol per state: bayar lagi, lihat struk, atau pesan lagi di meja yang sama.
            'urlBayar' => $pesanan->status_pesanan === OrderStatus::MenungguPembayaran
                ? route('customer.pay.qris', [$tenant, $kode]) : null,
            'urlStruk' => $pelacak['lunas'] ? route('customer.receipt', [$tenant, $kode, 'dari' => 'status']) : null,
            'urlMenu' => $pesanan->meja === null ? $this->alamatMenu($request) : route('customer.menu', [$tenant, $pesanan->meja->kode_qr]),
            'urlRiwayat' => route('customer.history', [$tenant, 'asal' => $kode]),
        ]);
    }

    // Hanya membaca database Ordexa; Pawoon tidak dipanggil dari sini.
    public function poll(Request $request, string $tenant, string $kode): JsonResponse
    {
        $pesanan = $this->pesanan($request, $kode);
        $pelacak = $this->tahan($request, $pesanan, PelacakPesanan::data($pesanan));

        return response()->json([
            'status_pesanan' => $pesanan->status_pesanan->value,
            'status_bayar' => $pelacak['status_bayar']->value,
            'langkah' => array_map(fn (array $l): array => [
                'label' => $l['label'],
                'waktu' => $l['waktu']?->toIso8601String(),
                'jam' => $l['waktu'] === null ? null : Format::jam($l['waktu']),
            ], $pelacak['langkah']),
        ] + array_intersect_key($pelacak, array_flip(['judul', 'langkah_aktif', 'tercatat_di_pos', 'selesai'])))
            ->header('Cache-Control', 'no-store');
    }

    // Hanya efek tampilan: status di database tidak berubah, langkah sesudah pembayaran cuma ditunda beberapa detik.
    /**
     * @param  array<string, mixed>  $pelacak
     * @return array<string, mixed>
     */
    private function tahan(Request $request, Order $pesanan, array $pelacak): array
    {
        // "Pembayaran Berhasil" langkah ketiga untuk tunai, kedua untuk QRIS.
        $tunai = $pelacak['metode'] === PaymentMethod::Tunai;
        $berhasil = $tunai ? 3 : 2;
        $jeda = $tunai ? self::JEDA_BERHASIL_TUNAI : self::JEDA_BERHASIL;

        if ($pelacak['langkah_aktif'] < $berhasil) {
            return $pelacak;
        }

        $kunci = "berhasil_tampil.{$pesanan->getKey()}";
        $sejak = (int) $request->session()->get($kunci, now()->getTimestamp());
        $request->session()->put($kunci, $sejak);

        if ($pelacak['langkah_aktif'] > $berhasil && now()->getTimestamp() - $sejak < $jeda) {
            foreach (array_keys($pelacak['langkah']) as $i) {
                if ($i >= $berhasil) {
                    $pelacak['langkah'][$i]['waktu'] = null;
                }
            }

            return ['judul' => $pelacak['langkah'][$berhasil - 1]['label'], 'langkah_aktif' => $berhasil, 'selesai' => false] + $pelacak;
        }

        return $pelacak;
    }

    // Pesanan milik perangkat ini; yang lewat batas bayar dibatalkan dulu.
    private function pesanan(Request $request, string $kode): Order
    {
        $pesanan = AksesPesanan::cari($request, $kode);
        $this->pembayaran->batalkanBilaLewat($pesanan);

        return $pesanan;
    }
}
