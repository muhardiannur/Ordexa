<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\QrisTagihan;
use App\Services\Order\BatasTunai;
use App\Services\Order\PembayaranPesanan;
use App\Services\QrCode\QrisQrRenderer;
use App\Services\QrCode\TableQrGenerator;
use App\Support\AksesPesanan;
use App\Support\StatusToko;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * C-05 Pembayaran QRIS, C-06 Bayar di Kasir, C-08 Gagal atau Kedaluwarsa.
 * Halaman selalu mengikuti keadaan pesanan: alamat yang tidak cocok dialihkan.
 */
class PaymentController extends CustomerController
{
    public function __construct(
        private readonly PembayaranPesanan $pembayaran,
        private readonly QrisTagihan $tagihan,
    ) {}

    // C-05.
    public function qris(Request $request, string $tenant, string $kode, QrisQrRenderer $gambar): View|RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        if ($this->halaman($pesanan) !== 'customer.pay.qris') {
            return $this->kePosisi($request, $pesanan);
        }

        $payment = $this->pembayaran->qrisAktif($pesanan);

        return view('customer.payment.qris', [
            'tenant' => $this->tenant($request),
            'order' => $pesanan,
            'urlMenu' => $this->alamatMenu($request),
            'payment' => [
                'total' => $payment->jumlah,
                'referensi' => $payment->referensi_gateway,
                // Hitung mundur membaca waktu kedaluwarsa transaksi, bukan timer sendiri.
                'sisa_detik' => $payment->sisaDetik(),
                'qr_svg' => $gambar->svg($this->tagihan->qrString($payment)),
                // Alat uji sandbox untuk Midtrans QRIS Simulator, tidak dikirim di Midtrans asli.
                'qr_url' => config('midtrans.is_production') ? null : $this->tagihan->qrUrl($payment),
                'status_url' => route('customer.pay.status', [$tenant, $kode], absolute: false),
                'unduh_url' => route('customer.pay.download', [$tenant, $kode], absolute: false),
            ],
        ]);
    }

    // Dipanggil berkala oleh C-05. Hanya membaca database: lunas datang dari webhook.
    public function status(Request $request, string $tenant, string $kode): JsonResponse
    {
        $pesanan = $this->pesanan($request, $kode);
        $halaman = $this->halaman($pesanan);
        $lunas = in_array($pesanan->status_pesanan, [OrderStatus::PesananDiterima, OrderStatus::Selesai], true);

        return response()->json([
            'status' => $lunas ? PaymentStatus::Dibayar->value
                : ($this->pembayaran->qrisTerakhir($pesanan)?->statusTampil() ?? PaymentStatus::Gagal)->value,
            // null berarti tetap menunggu di C-05.
            'tujuan' => $halaman === 'customer.pay.qris' ? null : route($halaman, [$tenant, $kode], absolute: false),
        ])->header('Cache-Control', 'no-store');
    }

    // "Unduh QR" di C-05.
    public function download(Request $request, string $tenant, string $kode, TableQrGenerator $gambar): Response|RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);
        $payment = $this->pembayaran->qrisAktif($pesanan);

        if ($pesanan->status_pesanan !== OrderStatus::MenungguPembayaran || $payment === null) {
            return $this->kePosisi($request, $pesanan);
        }

        return response($gambar->png($this->tagihan->qrString($payment), 10), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "attachment; filename=\"qris-{$pesanan->kode_pesanan}.png\"",
            'Cache-Control' => 'no-store',
        ]);
    }

    // C-08 "Coba Lagi": QRIS baru dengan order ID baru.
    public function retry(Request $request, string $tenant, string $kode): RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        if (StatusToko::nonaktif($this->tenant($request))) {
            return $this->tidakTersedia($request, $pesanan);
        }

        try {
            $this->pembayaran->mulaiQris($pesanan);
        } catch (MidtransException $e) {
            report($e);

            // Teks sendiri: tidak ada di Figma.
            return $this->kePosisi($request, $pesanan)->withErrors(['bayar' => 'QRIS belum bisa dibuat. Coba lagi atau bayar di kasir.']);
        }

        return $this->kePosisi($request, $pesanan);
    }

    // C-06.
    public function cash(Request $request, string $tenant, string $kode): View|RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        if ($this->halaman($pesanan) !== 'customer.pay.cash') {
            return $this->kePosisi($request, $pesanan);
        }

        return view('customer.payment.cash', ['tenant' => $this->tenant($request), 'order' => $pesanan, 'urlMenu' => $this->alamatMenu($request)]);
    }

    // "Bayar di Kasir" dari C-05 atau C-08.
    public function switchToCash(Request $request, string $tenant, string $kode, BatasTunai $batasTunai): RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        if ($pesanan->status_pesanan === OrderStatus::MenungguPembayaran && StatusToko::nonaktif($this->tenant($request))) {
            return $this->tidakTersedia($request, $pesanan);
        }

        // Batas yang sama dengan checkout (KT-124), supaya tidak bisa dilewati lewat pesanan QRIS.
        $kendala = $batasTunai->kunci($pesanan->id_meja, function () use ($request, $pesanan, $batasTunai): ?string {
            $kendala = $pesanan->status_pesanan === OrderStatus::MenungguPembayaran
                ? $batasTunai->kendala($this->sesi($request), $pesanan->id_meja)
                : null;

            if ($kendala === null) {
                $this->pembayaran->pindahTunai($pesanan);
            }

            return $kendala;
        });

        $posisi = $this->kePosisi($request, $pesanan);

        return $kendala === null ? $posisi : $posisi->withErrors(['bayar' => $kendala]);
    }

    // C-08.
    public function failed(Request $request, string $tenant, string $kode): View|RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        if ($this->halaman($pesanan) !== 'customer.pay.failed') {
            return $this->kePosisi($request, $pesanan);
        }

        return view('customer.payment.failed', [
            'tenant' => $this->tenant($request),
            'order' => $pesanan,
            'urlMenu' => $this->alamatMenu($request),
            // Dua varian layar: waktu habis atau ditolak.
            'jenis' => $this->pembayaran->qrisTerakhir($pesanan)?->statusTampil() === PaymentStatus::Kedaluwarsa ? 'kedaluwarsa' : 'gagal',
        ]);
    }

    // C-08 "Batalkan Pesanan" sesudah konfirmasi, kembali ke menu.
    public function cancel(Request $request, string $tenant, string $kode): RedirectResponse
    {
        $pesanan = $this->pesanan($request, $kode);

        return $this->pembayaran->batalkan($pesanan)
            ? redirect()->to($this->alamatMenu($request))
            : $this->kePosisi($request, $pesanan);
    }

    // Pesanan milik perangkat ini; yang sudah lewat batas bayar dibatalkan dulu.
    private function pesanan(Request $request, string $kode): Order
    {
        $pesanan = AksesPesanan::cari($request, $kode);
        $this->pembayaran->batalkanBilaLewat($pesanan);

        return $pesanan;
    }

    // Nama rute halaman yang cocok dengan keadaan pesanan.
    private function halaman(Order $pesanan): string
    {
        return match ($pesanan->status_pesanan) {
            OrderStatus::MenungguPembayaranTunai => 'customer.pay.cash',
            OrderStatus::MenungguPembayaran => $this->pembayaran->qrisAktif($pesanan) !== null ? 'customer.pay.qris' : 'customer.pay.failed',
            default => 'customer.order.status',
        };
    }

    private function kePosisi(Request $request, Order $pesanan): RedirectResponse
    {
        return redirect()->route($this->halaman($pesanan), [$this->tenant($request)->slug, $pesanan->kode_pesanan]);
    }

    // Toko ditutup sistem sesudah pesanan dibuat. Teks sendiri: tidak ada di Figma.
    private function tidakTersedia(Request $request, Order $pesanan): RedirectResponse
    {
        return $this->kePosisi($request, $pesanan)->withErrors(['bayar' => 'Pemesanan belum tersedia. Silakan pesan langsung ke kasir.']);
    }
}
