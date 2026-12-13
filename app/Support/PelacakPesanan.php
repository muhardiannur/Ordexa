<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;

/**
 * Pelacak 4 langkah C-07 (data-dan-status 2.6), dipakai juga banner B-09. Semuanya turunan dari
 * status pesanan, pembayaran, dan kirim ke POS, bukan kolom tersendiri. Butuh tenant aktif.
 */
final class PelacakPesanan
{
    /** Label langkah QRIS: bayar dulu, baru masuk kasir. */
    private const LANGKAH_QRIS = ['Belum Dibayar', 'Pembayaran Berhasil', 'Pesanan Diterima', 'Selesai'];

    /** Label langkah tunai mengikuti urutan kasir di Pawoon: terima dulu, baru dibayar. */
    private const LANGKAH_TUNAI = ['Belum Dibayar', 'Pesanan Diterima', 'Pembayaran Berhasil', 'Selesai'];

    /** Catatan di log sinkron saat kasir menekan terima pada pesanan tunai yang belum dibayar. */
    public const CATATAN_DITERIMA = 'Kasir menerima pesanan.';

    /** Catatan di log sinkron saat kasir membatalkan pesanan yang sudah dibayar. */
    public const CATATAN_DITOLAK = 'Pesanan lunas dibatalkan kasir.';

    // Saringan catatan pembatalan itu, dipakai juga daftar pesanan Owner lewat relasi logSinkron.
    public static function catatanDitolak(Builder|Relation $q): void
    {
        $q->where('jenis_aksi', SyncAction::BacaStatus)->where('pesan_galat', self::CATATAN_DITOLAK);
    }

    // Sudah dibayar tetapi dibatalkan kasir: uangnya menunggu dikembalikan (KT-46).
    public static function ditolakKasir(Order $pesanan): bool
    {
        return self::waktuDitolak($pesanan) !== null;
    }

    // Waktu Ordexa membaca pembatalannya; null bila tidak dibatalkan.
    public static function waktuDitolak(Order $pesanan): ?Carbon
    {
        return $pesanan->status_pesanan !== OrderStatus::PesananDiterima ? null
            : $pesanan->logSinkron()->where(fn (Builder $q) => self::catatanDitolak($q))->oldest('waktu')->first()?->waktu;
    }

    // Kasir sudah menekan terima.
    public static function diterimaKasir(Order $pesanan): bool
    {
        return $pesanan->logSinkron()->where('jenis_aksi', SyncAction::BacaStatus)
            ->where('pesan_galat', self::CATATAN_DITERIMA)->exists();
    }

    // Judul kartu C-07: label langkah aktif, kecuali tunai yang belum masuk kasir.
    public static function label(Order $pesanan): string
    {
        $aktif = self::langkahAktif($pesanan);

        return match (true) {
            self::ditolakKasir($pesanan) => 'Tidak Bisa Diproses',
            $aktif === null => 'Dibatalkan',
            $aktif === 0 => 'Meneruskan Pesanan',
            default => self::urutan(self::tunai($pesanan))[$aktif - 1],
        };
    }

    // Tunai: masih menunggu dibayar di kasir, atau pembayaran yang berhasil memang tunai.
    private static function tunai(Order $pesanan): bool
    {
        return $pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai
            || $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)
                ->where('metode', PaymentMethod::Tunai)->exists();
    }

    /** @return list<string> */
    private static function urutan(bool $tunai): array
    {
        return $tunai ? self::LANGKAH_TUNAI : self::LANGKAH_QRIS;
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

    // null: dibatalkan atau ditolak kasir, tanpa pelacak. 0: tunai belum masuk kasir, belum ada langkah aktif.
    public static function langkahAktif(Order $pesanan): ?int
    {
        return match ($pesanan->status_pesanan) {
            OrderStatus::Dibatalkan => null,
            OrderStatus::MenungguPembayaran => 1,
            // Tunai maju ke "Pesanan Diterima" begitu kasir menekan terima, walau belum dibayar.
            OrderStatus::MenungguPembayaranTunai => match (true) {
                ! self::tercatat($pesanan) => 0,
                self::diterimaKasir($pesanan) => 2,
                default => 1,
            },
            // Tunai yang baru lunas ada di "Pembayaran Berhasil", langkah ketiganya.
            OrderStatus::PesananDiterima => match (true) {
                self::ditolakKasir($pesanan) => null,
                self::tunai($pesanan) || self::tercatat($pesanan) => 3,
                default => 2,
            },
            // Kasir sudah mengonfirmasi di POS.
            OrderStatus::Selesai => 4,
        };
    }

    // Isi pelacak untuk halaman dan endpoint status. Hanya langkah yang tercapai yang punya waktu.
    /** @return array<string, mixed> */
    public static function data(Order $pesanan): array
    {
        $aktif = self::langkahAktif($pesanan);
        $dibayar = $pesanan->pembayaran()->where('status_pembayaran', PaymentStatus::Dibayar)->latest('id_pembayaran')->first();
        $percobaan = $dibayar ?? $pesanan->pembayaran()->latest('id_pembayaran')->first();
        $tunai = self::tunai($pesanan);

        // Langkah kedua dan ketiga bertukar antara QRIS dan tunai.
        [$kedua, $ketiga] = $tunai
            ? [self::waktuKasirMenerima($pesanan) ?? $dibayar?->waktu_bayar, $dibayar?->waktu_bayar]
            : [$dibayar?->waktu_bayar, self::waktuDiterima($pesanan, $dibayar?->waktu_bayar)];
        $waktu = [
            $aktif >= 1 ? $pesanan->waktu_dibuat : null,
            $aktif >= 2 ? $kedua : null,
            $aktif >= 3 ? $ketiga : null,
            $aktif === 4 ? self::waktuSelesai($pesanan) : null,
        ];

        return [
            'judul' => self::label($pesanan),
            'langkah_aktif' => $aktif,
            'langkah' => array_map(fn (string $label, ?Carbon $w): array => ['label' => $label, 'waktu' => $w], self::urutan($tunai), $waktu),
            'metode' => $percobaan?->metode ?? ($tunai ? PaymentMethod::Tunai : PaymentMethod::Qris),
            'status_bayar' => self::lunas($pesanan) ? PaymentStatus::Dibayar : ($percobaan?->statusTampil() ?? PaymentStatus::Menunggu),
            // Hanya ya atau tidak: pelanggan tidak melihat galat atau isi log sinkron.
            'tercatat_di_pos' => self::tercatat($pesanan),
            'lunas' => self::lunas($pesanan),
            'ditolak' => self::ditolakKasir($pesanan),
            // Tidak ada lagi yang ditunggu, halaman boleh berhenti memeriksa.
            'selesai' => $aktif === 4 || $aktif === null,
        ];
    }

    // Waktu Ordexa membaca kasir menekan terima (tunai).
    private static function waktuKasirMenerima(Order $pesanan): ?Carbon
    {
        return $pesanan->logSinkron()->where('jenis_aksi', SyncAction::BacaStatus)
            ->where('pesan_galat', self::CATATAN_DITERIMA)->oldest('waktu')->first()?->waktu;
    }

    // Waktu Ordexa membaca konfirmasi kasir: catatan baca status yang terakhir.
    private static function waktuSelesai(Order $pesanan): ?Carbon
    {
        return $pesanan->logSinkron()->where('jenis_aksi', SyncAction::BacaStatus)->latest('waktu')->first()?->waktu
            ?? $pesanan->updated_at;
    }

    // Waktu POS menerima, tetapi tidak lebih awal dari waktu bayar (tunai dikirim sebelum dibayar).
    private static function waktuDiterima(Order $pesanan, ?Carbon $waktuBayar): ?Carbon
    {
        $masuk = $pesanan->logSinkron()->where('jenis_aksi', SyncAction::KirimPesanan)
            ->where('status', PosSyncStatus::Berhasil)->oldest('waktu')->first()?->waktu;

        return $masuk === null || ($waktuBayar !== null && $waktuBayar->gt($masuk)) ? $waktuBayar : $masuk;
    }
}
