<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Jobs\Middleware\UseTenant;
use App\Models\Order;
use App\Models\PosIntegration;
use App\Models\SyncLog;
use App\Notifications\OrderRejectedNotification;
use App\Services\Order\PembayaranPesanan;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonTransactionService;
use App\Support\NotifikasiOwner;
use App\Support\PelacakPesanan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Baca status pesanan satu tenant dari POS (POS-12), dipicu PollPosTransactions. Satu kali baca
 * transaksi dalam jendela waktu, lalu tiap pesanan yang sudah masuk POS dicocokkan lewat id_pesanan_pos:
 * - tunai menunggu bayar: kasir menekan terima -> dicatat saja, pelanggan diberi tahu; transaksi diselesaikan ->
 *   lunas lalu Selesai (KT-43); kasir membatalkan -> Dibatalkan (KT-41)
 * - Pesanan Diterima: kasir menekan terima atau transaksi ditutup di POS -> Selesai (TBD: KT-44); dibatalkan
 *   kasir -> status tetap, pelanggan dan Owner diberi tahu (KT-46)
 * Pesanan yang tidak ditemukan di jendela dibiarkan; ketiadaan di daftar bukan bukti dihapus.
 */
class SyncOrderStatusFromPos implements ShouldQueue
{
    use Queueable;

    // Pembacaan berikutnya sudah dijadwalkan polling, jadi tidak perlu diulang.
    public int $tries = 1;

    public int $timeout = 80;

    public function __construct(public readonly int $idTenant) {}

    /** @return list<object> */
    public function middleware(): array
    {
        // Pembacaan yang tumpang tindih untuk tenant yang sama dilewati, tanpa diantrekan ulang.
        return [new UseTenant($this->idTenant), (new WithoutOverlapping("baca-pos-{$this->idTenant}"))->dontRelease()->expireAfter(120)];
    }

    public function handle(PawoonTransactionService $transaksi, PembayaranPesanan $pembayaran): void
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null || $integrasi->status_koneksi !== PosConnectionStatus::Terhubung || ! $integrasi->pengaturanLengkap()) {
            return;
        }

        // Jendela dimulai dari pesanan tertua yang masih ditunggu, paling jauh sekian jam ke belakang (KT-106).
        $pesanan = Order::query()->whereNotNull('id_pesanan_pos')
            ->whereIn('status_pesanan', [OrderStatus::MenungguPembayaranTunai, OrderStatus::PesananDiterima])
            ->where('waktu_dibuat', '>=', now()->subHours((int) config('pawoon.poll_jendela_jam')))
            ->get();

        if ($pesanan->isEmpty()) {
            return;
        }

        try {
            $daftar = collect($transaksi->daftar($integrasi, $pesanan->min('waktu_dibuat'), now()->addMinutes(5)))
                ->filter(fn (array $t): bool => filled($t['id'] ?? null))->keyBy(fn (array $t): string => (string) $t['id']);
        } catch (PawoonException $e) {
            // Galat kredensial sudah menandai koneksi Gagal; gangguan lain dicoba lagi di pembacaan berikutnya.
            Log::warning('pos.baca_gagal', ['id_tenant' => $this->idTenant, 'galat' => $e->getMessage()]);

            return;
        }

        PosIntegration::query()->whereKey($integrasi->getKey())->update(['terakhir_sinkron' => now()]);

        foreach ($pesanan as $p) {
            $data = $daftar->get((string) $p->id_pesanan_pos);

            if ($data === null) {
                continue;
            }

            // Satu pesanan bermasalah tidak boleh menghentikan yang lain.
            try {
                $this->periksa($p, $data, $pembayaran);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    // Terapkan apa yang dilakukan kasir pada satu transaksi.
    /** @param  array<string, mixed>  $data */
    private function periksa(Order $pesanan, array $data, PembayaranPesanan $pembayaran): void
    {
        $dihapus = PawoonTransactionService::dihapus($data);
        $diterima = PawoonTransactionService::diterima($data);
        $selesai = PawoonTransactionService::selesai($data);

        if ($pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai) {
            if ($dihapus) {
                if ($pembayaran->batalkanOlehKasir($pesanan)) {
                    $this->catat($pesanan, 'Pesanan dihapus kasir di POS.');
                }

                return;
            }

            // Uang baru dianggap diterima saat kasir menyelesaikan transaksinya, bukan saat menekan terima (KT-43).
            // Baris pembayaran di POS tidak dipakai: Pawoon mencatat `payment` kiriman Ordexa lunas sejak pesanan masuk.
            if (! $selesai) {
                // Baru diterima: dicatat sekali supaya pelanggan tahu pesanannya sudah di tangan kasir.
                if ($diterima && ! PelacakPesanan::diterimaKasir($pesanan)) {
                    $this->catat($pesanan, PelacakPesanan::CATATAN_DITERIMA);
                }

                return;
            }

            if (! $pembayaran->konfirmasiTunai($pesanan)) {
                return;
            }

            $this->catat($pesanan, 'Kasir menerima pembayaran tunai.');
            // Pesanan tunai baru mengurangi stok di POS setelah transaksinya selesai (KT-117).
            rescue(fn () => SyncProductStockFromPos::dispatch($this->idTenant)->delay(now()->addSeconds(5)));
        }

        // Uangnya sudah masuk, jadi status tidak diubah. Sekali saja: dicatat, pelanggan dan Owner diberi tahu
        // supaya uangnya dikembalikan manual (KT-46).
        if ($dihapus) {
            if (! PelacakPesanan::ditolakKasir($pesanan)) {
                $this->catat($pesanan, PelacakPesanan::CATATAN_DITOLAK);
                Log::warning('pos.transaksi_dihapus_setelah_lunas', ['id_pesanan' => $pesanan->getKey()]);
                rescue(fn () => NotifikasiOwner::kirim(new OrderRejectedNotification($pesanan->kode_pesanan, $pesanan->total_harga)));
            }

            return;
        }

        // QRIS sudah lunas, jadi menekan terima sudah menutup pesanan.
        if (($selesai || $diterima) && $pembayaran->selesaikan($pesanan)) {
            $this->catat($pesanan, 'Transaksi ditutup di POS.');
        }
    }

    // Catatan perubahan status dari POS. Pembacaan rutin yang tidak mengubah apa pun tidak dicatat.
    private function catat(Order $pesanan, string $pesan): void
    {
        SyncLog::query()->create([
            'id_pesanan' => $pesanan->getKey(),
            'jenis_aksi' => SyncAction::BacaStatus,
            'status' => PosSyncStatus::Berhasil,
            'jumlah_percobaan' => 1,
            'pesan_galat' => $pesan,
            'waktu' => now(),
        ]);
    }
}
