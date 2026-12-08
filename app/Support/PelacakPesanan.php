<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Models\Order;
use Illuminate\Support\Carbon;

/**
 * Pelacak 3 langkah C-07 (data-dan-status 2.6), dipakai juga banner B-09. Semuanya turunan dari
 * status pesanan, pembayaran, dan kirim ke POS, bukan kolom tersendiri. Butuh tenant aktif.
 */
final class PelacakPesanan
{
    /** Label langkah 1 sampai 3, sama untuk QRIS dan tunai. */
    private const LANGKAH = ['Menunggu Pembayaran', 'Pembayaran Berhasil', 'Pesanan Diterima'];

    // Judul kartu C-07: label langkah aktif, kecuali tunai yang belum masuk kasir.
    public static function label(Order $pesanan): string
    {
        $aktif = self::langkahAktif($pesanan);

        return match (true) {
            $aktif === null => 'Dibatalkan',
            $aktif === 0 => 'Meneruskan Pesanan',
            default => self::LANGKAH[$aktif - 1],
        };
    }

    // Pembayaran sudah tercatat.
    public static function lunas(Order $pesanan): bool
    {
        return in_array($pesanan->status_pesanan, [OrderStatus::PesananDiterima, OrderStatus::Selesai], true);
    }

    // POS sudah menerima pesanan. Selesai berarti kasir sudah menutupnya di POS.
    public static function tercatat(Order $pesanan): bool
    {
        return $pesanan->status_pesanan === OrderStatus::Selesai || $pesanan->status_sinkron_pos === PosSyncStatus::Berhasil;
    }

    // null: dibatalkan, tanpa pelacak. 0: tunai belum masuk kasir, belum ada langkah aktif.
    public static function langkahAktif(Order $pesanan): ?int
    {
        return match ($pesanan->status_pesanan) {
            OrderStatus::Dibatalkan => null,
            OrderStatus::MenungguPembayaran => 1,
            OrderStatus::MenungguPembayaranTunai => self::tercatat($pesanan) ? 1 : 0,
            OrderStatus::PesananDiterima, OrderStatus::Selesai => self::tercatat($pesanan) ? 3 : 2,
        };
    }

    // Isi pelacak untuk halaman dan endpoint status. Hanya langkah yang tercapai yang punya waktu.
    /** @return array<string, mixed> */
    public static function data(Order $pesanan): array
    {
        $aktif = self::langkahAktif($pesanan);
        $dibayar = $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)->latest('id_pembayaran')->first();
        $percobaan = $dibayar ?? $pesanan->pembayaran()->latest('id_pembayaran')->first();
        $tunai = $pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai;

        $waktu = [
            $aktif >= 1 ? $pesanan->waktu_dibuat : null,
            $aktif >= 2 ? $dibayar?->waktu_bayar : null,
            $aktif === 3 ? self::waktuDiterima($pesanan, $dibayar?->waktu_bayar) : null,
        ];

        return [
            'judul' => self::label($pesanan),
            'langkah_aktif' => $aktif,
            'langkah' => array_map(fn (string $label, ?Carbon $w): array => ['label' => $label, 'waktu' => $w], self::LANGKAH, $waktu),
            'metode' => $percobaan?->metode ?? ($tunai ? PaymentMethod::Tunai : PaymentMethod::Qris),
            'status_bayar' => self::lunas($pesanan) ? PaymentStatus::Dibayar : ($percobaan?->statusTampil() ?? PaymentStatus::Menunggu),
            // Hanya ya atau tidak: pelanggan tidak melihat galat atau isi log sinkron.
            'tercatat_di_pos' => self::tercatat($pesanan),
            'lunas' => self::lunas($pesanan),
            // Tidak ada lagi yang ditunggu, halaman boleh berhenti memeriksa.
            'selesai' => $aktif === 3 || $aktif === null,
        ];
    }

    // Waktu POS menerima, tetapi tidak lebih awal dari waktu bayar (tunai dikirim sebelum dibayar).
    private static function waktuDiterima(Order $pesanan, ?Carbon $waktuBayar): ?Carbon
    {
        $masuk = $pesanan->logSinkron()->where('jenis_aksi', SyncAction::KirimPesanan)
            ->where('status', PosSyncStatus::Berhasil)->oldest('waktu')->first()?->waktu;

        return $masuk === null || ($waktuBayar !== null && $waktuBayar->gt($masuk)) ? $waktuBayar : $masuk;
    }
}
