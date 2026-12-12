<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Events\PesananLunas;
use App\Jobs\SendOrderToPos;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans\MidtransClient;
use App\Services\Midtrans\MidtransException;
use App\Services\Midtrans\QrisTagihan;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pembayaran pesanan Customer (C-05, C-06, C-08): QRIS baru, pindah ke tunai, batal, lunas, dan
 * batal otomatis. Perubahan status mengunci baris pesanan supaya webhook dan klik pelanggan tidak
 * saling menimpa. Butuh tenant aktif.
 */
class PembayaranPesanan
{
    public function __construct(
        private readonly QrisTagihan $tagihan,
        private readonly MidtransClient $midtrans,
    ) {}

    // QRIS yang masih berlaku dipakai ulang; selain itu percobaan baru dengan order ID baru.
    // null berarti pesanannya sudah tidak menunggu QRIS.
    /** @throws MidtransException */
    public function mulaiQris(Order $pesanan): ?Payment
    {
        // Dikunci supaya klik ganda tidak membuat dua tagihan.
        return Cache::lock("bayar-pesanan:{$pesanan->getKey()}", 60)->block(15, function () use ($pesanan): ?Payment {
            $pesanan->refresh();

            if ($pesanan->status_pesanan !== OrderStatus::MenungguPembayaran) {
                return null;
            }

            $aktif = $this->qrisAktif($pesanan);

            return $aktif !== null && $aktif->sisaDetik() > QrisTagihan::SISA_MINIMAL
                ? $aktif
                : $this->tagihan->buat(PaymentType::Pesanan, $pesanan->getKey(), $pesanan->total_harga);
        });
    }

    // Percobaan QRIS terakhir pesanan ini.
    public function qrisTerakhir(Order $pesanan): ?Payment
    {
        return $pesanan->pembayaran()->where('metode', PaymentMethod::Qris)->latest('id_pembayaran')->first();
    }

    // QRIS terakhir yang masih bisa dipindai.
    public function qrisAktif(Order $pesanan): ?Payment
    {
        $payment = $this->qrisTerakhir($pesanan);

        return $payment !== null && $payment->statusTampil() === PaymentStatus::Menunggu && $this->tagihan->qrString($payment) !== null
            ? $payment
            : null;
    }

    // Pindah dari QRIS ke bayar di kasir; QRIS lama dibiarkan kedaluwarsa.
    public function pindahTunai(Order $pesanan): bool
    {
        $baru = false;

        $bisa = $this->kunci($pesanan, function (Order $baris) use (&$baru): bool {
            if ($baris->status_pesanan === OrderStatus::MenungguPembayaranTunai) {
                return true;
            }

            if ($baris->status_pesanan !== OrderStatus::MenungguPembayaran) {
                return false;
            }

            $baru = true;
            $baris->update(['status_pesanan' => OrderStatus::MenungguPembayaranTunai]);
            Payment::query()->create([
                'id_pesanan_atau_langganan' => $baris->getKey(),
                'jenis_pembayaran' => PaymentType::Pesanan,
                'metode' => PaymentMethod::Tunai,
                'status_pembayaran' => PaymentStatus::Menunggu,
                'jumlah' => $baris->total_harga,
            ]);

            return true;
        });

        // Baru sekarang pesanan perlu diteruskan ke POS sebagai belum dibayar.
        if ($baru) {
            rescue(fn () => SendOrderToPos::antrekan($pesanan));
        }

        return $bisa;
    }

    // Batal oleh pelanggan, hanya selama masih menunggu QRIS. Tunai hanya dibatalkan kasir.
    public function batalkan(Order $pesanan): bool
    {
        return $this->kunci($pesanan, function (Order $baris): bool {
            if ($baris->status_pesanan === OrderStatus::MenungguPembayaran) {
                $baris->update(['status_pesanan' => OrderStatus::Dibatalkan]);
            }

            return $baris->status_pesanan === OrderStatus::Dibatalkan;
        });
    }

    /**
     * Dipanggil webhook setelah Midtrans memastikan lunas. Idempoten: false bila tidak ada yang
     * perlu dikerjakan lagi. PesananLunas dikirim sekali per pesanan.
     */
    public function lunas(Payment $payment, Carbon $waktuBayar): bool
    {
        $pesanan = Order::query()->findOrFail($payment->id_pesanan_atau_langganan);

        $baruLunas = $this->kunci($pesanan, function (Order $baris) use ($payment, $waktuBayar): bool {
            $percobaan = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($percobaan->status_pembayaran === PaymentStatus::Dibayar) {
                return false;
            }

            $percobaan->update(['status_pembayaran' => PaymentStatus::Dibayar, 'waktu_bayar' => $waktuBayar]);

            // Pesanan sudah lunas lewat percobaan lain atau sudah dibatalkan: uang ini dikembalikan manual.
            if (! in_array($baris->status_pesanan, [OrderStatus::MenungguPembayaran, OrderStatus::MenungguPembayaranTunai], true)) {
                // TBD: KT-32, KT-103
                Log::warning('pesanan.perlu_refund_manual', [
                    'referensi' => $percobaan->referensi_gateway,
                    'id_pesanan' => $baris->getKey(),
                    'status_pesanan' => $baris->status_pesanan->value,
                ]);

                return false;
            }

            // Tagihan tunai yang sempat dibuat tidak berlaku lagi.
            $baris->pembayaran()->where('metode', PaymentMethod::Tunai)->where('status_pembayaran', PaymentStatus::Menunggu)
                ->update(['status_pembayaran' => PaymentStatus::Kedaluwarsa]);
            $baris->update(['status_pesanan' => OrderStatus::PesananDiterima]);

            return true;
        });

        $this->tagihan->lupakan($payment);

        if ($baruLunas) {
            PesananLunas::dispatch((int) $pesanan->id_tenant, (int) $pesanan->getKey());
        }

        return $baruLunas;
    }

    /**
     * Kasir menerima pembayaran tunai di POS (terbaca lewat polling, POS-12). Idempoten: false bila
     * pesanan sudah tidak menunggu bayar tunai. PesananLunas dikirim sekali, seperti pelunasan QRIS,
     * jadi struk terkirim dan pemantauan Owner ikut berjalan.
     */
    public function konfirmasiTunai(Order $pesanan, ?Carbon $waktuBayar = null): bool
    {
        $baru = $this->kunci($pesanan, function (Order $baris) use ($waktuBayar): bool {
            if ($baris->status_pesanan !== OrderStatus::MenungguPembayaranTunai) {
                return false;
            }

            // Tidak lebih awal dari pesanan dibuat dan tidak di masa depan, apa pun jam di POS.
            $waktu = $waktuBayar === null || $waktuBayar->lt($baris->waktu_dibuat) || $waktuBayar->isFuture() ? now() : $waktuBayar;
            $tunai = $baris->pembayaran()->lockForUpdate()->where('metode', PaymentMethod::Tunai)
                ->where('status_pembayaran', PaymentStatus::Menunggu)->latest('id_pembayaran')->first();

            if ($tunai !== null) {
                $tunai->update(['status_pembayaran' => PaymentStatus::Dibayar, 'waktu_bayar' => $waktu]);
            } else {
                Payment::query()->create([
                    'id_pesanan_atau_langganan' => $baris->getKey(),
                    'jenis_pembayaran' => PaymentType::Pesanan,
                    'metode' => PaymentMethod::Tunai,
                    'status_pembayaran' => PaymentStatus::Dibayar,
                    'jumlah' => $baris->total_harga,
                    'waktu_bayar' => $waktu,
                ]);
            }

            // QRIS yang sempat dibuat tidak berlaku lagi; bila tetap dibayar, jadi refund manual di lunas().
            $baris->pembayaran()->where('metode', PaymentMethod::Qris)->where('status_pembayaran', PaymentStatus::Menunggu)
                ->update(['status_pembayaran' => PaymentStatus::Kedaluwarsa]);
            $baris->update(['status_pesanan' => OrderStatus::PesananDiterima]);

            return true;
        });

        if ($baru) {
            PesananLunas::dispatch((int) $pesanan->id_tenant, (int) $pesanan->getKey());
        }

        return $baru;
    }

    // Kasir menghapus pesanan tunai di POS sebelum dibayar: Dibatalkan (KT-41). Yang sudah lunas tidak disentuh.
    public function batalkanOlehKasir(Order $pesanan): bool
    {
        return $this->kunci($pesanan, function (Order $baris): bool {
            if ($baris->status_pesanan !== OrderStatus::MenungguPembayaranTunai) {
                return false;
            }

            $baris->pembayaran()->where('status_pembayaran', PaymentStatus::Menunggu)
                ->update(['status_pembayaran' => PaymentStatus::Gagal]);
            $baris->update(['status_pesanan' => OrderStatus::Dibatalkan]);

            return true;
        });
    }

    // Kasir menutup transaksi di POS: Pesanan Diterima menjadi Selesai. TBD: KT-44.
    public function selesaikan(Order $pesanan): bool
    {
        return $this->kunci($pesanan, function (Order $baris): bool {
            if ($baris->status_pesanan !== OrderStatus::PesananDiterima) {
                return false;
            }

            $baris->update(['status_pesanan' => OrderStatus::Selesai]);

            return true;
        });
    }

    /**
     * Pesanan QRIS yang dibiarkan sampai batas waktu menjadi Dibatalkan. Batasnya dihitung dari
     * habisnya percobaan terakhir, supaya C-08 sempat menawarkan Coba Lagi. TBD: KT-31.
     */
    public function batalkanBilaLewat(Order $pesanan): bool
    {
        if ($pesanan->status_pesanan !== OrderStatus::MenungguPembayaran) {
            return false;
        }

        $terakhir = $this->qrisTerakhir($pesanan);
        $habis = match (true) {
            $terakhir === null => $pesanan->waktu_dibuat,
            $terakhir->status_pembayaran === PaymentStatus::Gagal => $terakhir->updated_at,
            default => $terakhir->waktu_kedaluwarsa,
        };

        if ($habis->copy()->addMinutes((int) config('midtrans.batas_tindakan'))->isFuture()) {
            return false;
        }

        // Halaman yang diperiksa tiap beberapa detik tidak boleh memanggil Midtrans sesering itu.
        if (! Cache::add("batal-pesanan:{$pesanan->getKey()}", true, 30)) {
            return false;
        }

        if ($this->mungkinSudahDibayar($pesanan)) {
            return false;
        }

        return $this->kunci($pesanan, function (Order $baris) use ($terakhir): bool {
            // Pelanggan bisa saja baru menekan Coba Lagi.
            if ($baris->status_pesanan !== OrderStatus::MenungguPembayaran
                || $this->qrisTerakhir($baris)?->getKey() !== $terakhir?->getKey()) {
                return false;
            }

            $baris->pembayaran()->where('status_pembayaran', PaymentStatus::Menunggu)
                ->update(['status_pembayaran' => PaymentStatus::Kedaluwarsa]);
            $baris->update(['status_pesanan' => OrderStatus::Dibatalkan]);

            return true;
        });
    }

    // Jangan batalkan yang uangnya sudah masuk tetapi notifikasinya belum sampai.
    // Pelunasannya tetap hanya lewat webhook.
    private function mungkinSudahDibayar(Order $pesanan): bool
    {
        $menunggu = $pesanan->pembayaran()->where('metode', PaymentMethod::Qris)
            ->where('status_pembayaran', PaymentStatus::Menunggu)->get();

        foreach ($menunggu as $percobaan) {
            try {
                $status = $this->midtrans->status($percobaan->referensi_gateway)['transaction_status'];
            } catch (MidtransException $e) {
                // 404: Midtrans tidak mengenal order ini. Galat lain: tunda, coba lagi nanti.
                if ($e->getCode() === 404) {
                    continue;
                }

                return true;
            }

            if (in_array($status, ['settlement', 'capture'], true)) {
                Log::warning('pesanan.lunas_menunggu_notifikasi', ['referensi' => $percobaan->referensi_gateway]);

                return true;
            }
        }

        return false;
    }

    // Jalankan perubahan dengan baris pesanan terkunci, lalu segarkan objek pemanggil.
    /** @param  Closure(Order): bool  $kerja */
    private function kunci(Order $pesanan, Closure $kerja): bool
    {
        $hasil = DB::transaction(fn (): bool => $kerja(Order::query()->lockForUpdate()->findOrFail($pesanan->getKey())));
        $pesanan->refresh();

        return $hasil;
    }
}
