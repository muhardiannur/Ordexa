<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentMethod;
use App\Http\Requests\Customer\CheckoutRequest;
use App\Services\Midtrans\MidtransException;
use App\Services\Order\Keranjang;
use App\Services\Order\PembayaranPesanan;
use App\Services\Order\PembuatPesanan;
use App\Services\Order\PenandaHalaman;
use App\Support\StatusToko;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** C-04 Checkout, email, dan metode pembayaran. */
class CheckoutController extends CustomerController
{
    public function __construct(
        private readonly Keranjang $keranjang,
        private readonly PembuatPesanan $pembuat,
        private readonly PembayaranPesanan $pembayaran,
        private readonly PenandaHalaman $penanda,
    ) {}

    // Keranjang kosong, bermasalah, atau toko tidak menerima pesanan dikembalikan ke C-03.
    public function create(Request $request): View|RedirectResponse
    {
        $tenant = $this->tenant($request);
        $sesi = $this->sesi($request);
        $isi = $this->keranjang->isi($sesi);

        $kendala = StatusToko::pesanKendala($tenant);

        // Alasan toko tidak menerima pesanan ikut dibawa ke C-03.
        if ($kendala !== null) {
            return redirect()->route('customer.cart', $tenant->slug)->withErrors(['keranjang' => $kendala]);
        }

        // Galat per item sudah dihitung ulang oleh C-03.
        if ($isi === [] || array_filter(array_column($isi, 'galat')) !== []) {
            return redirect()->route('customer.cart', $tenant->slug);
        }

        $this->keranjang->tandaiDilihat($sesi, $isi);

        return view('customer.checkout', [
            'tenant' => $tenant,
            'items' => $isi,
            'versi' => $this->penanda->keranjang($tenant, $isi),
            'urlVersi' => route('customer.menu.version', [$tenant->slug, 'untuk' => 'keranjang'], false),
            'ringkasan' => $this->keranjang->ringkasan($sesi, $isi),
            'email' => $sesi->email(),
            'namaMeja' => $this->namaMeja($request),
        ]);
    }

    // "Bayar": buat pesanan, lalu ke C-05 atau C-06.
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $tenant = $this->tenant($request);
        $sesi = $this->sesi($request);
        $data = $request->validated();
        $metode = PaymentMethod::from($data['metode']);

        $pesanan = $this->pembuat->buat($tenant, $sesi, $data['email'], $metode, $data['catatan'] ?? null);

        $sesi->simpanKeranjang([]);
        $sesi->catatPesanan($pesanan->getKey(), $data['email']);
        $tujuan = [$tenant->slug, $pesanan->kode_pesanan];

        if ($metode === PaymentMethod::Tunai) {
            return redirect()->route('customer.pay.cash', $tujuan);
        }

        try {
            $this->pembayaran->mulaiQris($pesanan);
        } catch (MidtransException $e) {
            // Pesanan sudah ada; C-08 menawarkan Coba Lagi atau bayar di kasir.
            report($e);

            return redirect()->route('customer.pay.failed', $tujuan);
        }

        return redirect()->route('customer.pay.qris', $tujuan);
    }
}
