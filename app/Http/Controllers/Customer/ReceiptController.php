<?php

namespace App\Http\Controllers\Customer;

use App\Jobs\ResendDigitalReceipt;
use App\Support\AksesPesanan;
use App\Support\PelacakPesanan;
use App\Support\StrukPesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** C-09 Struk Digital dan Detail Transaksi. */
class ReceiptController extends CustomerController
{
    /** Paling banyak sekian kiriman ulang per pesanan dalam 10 menit. */
    private const BATAS_KIRIM = 3;

    // Belum lunas atau dibatalkan tampil sebagai detail transaksi tanpa struk.
    public function show(Request $request, string $tenant, string $kode): View|RedirectResponse
    {
        try {
            $pesanan = AksesPesanan::cari($request, $kode);
        } catch (NotFoundHttpException $e) {
            // Tautan di email struk sering dibuka di perangkat lain: arahkan ke akses riwayat lewat email.
            // Berlaku untuk kode apa pun, jadi tidak membocorkan pesanan mana yang ada.
            if ($request->query('dari') === 'email') {
                return redirect()->route('customer.history.access', $tenant);
            }

            throw $e;
        }

        return view('customer.receipt', [
            'tenant' => $this->tenant($request),
            'order' => $pesanan,
            'struk' => StrukPesanan::data($pesanan, $this->tenant($request)),
            'statusStruk' => $pesanan->status_struk->value,
            'urlRiwayat' => route('customer.history', $tenant),
        ]);
    }

    // "Kirim Ulang Struk ke Email" (RIW-5): selalu ke email pesanan, tanpa isian alamat.
    public function resend(Request $request, string $tenant, string $kode): RedirectResponse
    {
        $pesanan = AksesPesanan::cari($request, $kode);
        $kembali = redirect()->route('customer.receipt', [$tenant, $kode]);

        if (! PelacakPesanan::lunas($pesanan)) {
            return $kembali;
        }

        $kunci = "struk:{$pesanan->getKey()}";

        // Teks sendiri: tidak ada di Figma.
        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_KIRIM)) {
            return $kembali->with('toast', ['variant' => 'warning', 'message' => 'Struk baru saja dikirim. Coba lagi beberapa menit lagi.']);
        }

        RateLimiter::hit($kunci, 600);

        try {
            ResendDigitalReceipt::dispatch((int) $pesanan->id_tenant, (int) $pesanan->getKey(), true);
        } catch (Throwable $e) {
            report($e);

            // Teks sendiri: tidak ada di Figma.
            return $kembali->with('toast', ['variant' => 'error', 'message' => 'Struk belum bisa dikirim. Coba lagi nanti.']);
        }

        return $kembali->with('toast', ['variant' => 'success', 'message' => 'Struk dikirim ulang ke email kamu']);
    }
}
