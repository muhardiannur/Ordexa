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
use App\Services\Order\PembayaranPesanan;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonTransactionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Baca status pesanan satu tenant dari POS (POS-12), dipicu PollPosTransactions. Satu kali baca
 * transaksi dalam jendela waktu, lalu tiap pesanan yang sudah masuk POS dicocokkan lewat id_pesanan_pos:
 * - tunai menunggu bayar: kasir menerima pembayaran -> lunas; kasir menghapus -> Dibatalkan (KT-41)
 * - Pesanan Diterima: transaksi ditutup di POS -> Selesai (TBD: KT-44)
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
                $this->periksa($p, $data, $integrasi, $transaksi, $pembayaran);
            } catch (PawoonException $e) {
                Log::warning('pos.baca_pesanan_gagal', ['id_pesanan' => $p->getKey(), 'galat' => $e->getMessage()]);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    // Terapkan apa yang dilakukan kasir pada satu transaksi.
    /** @param  array<string, mixed>  $data */
    private function periksa(Order $pesanan, array $data, PosIntegration $integrasi, PawoonTransactionService $transaksi, PembayaranPesanan $pembayaran): void
    {
        $dihapus = PawoonTransactionService::dihapus($data);

        if ($pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai) {
            if ($dihapus) {
                if ($pembayaran->batalkanOlehKasir($pesanan)) {
                    $this->catat($pesanan, 'Pesanan dihapus kasir di POS.');
                }

                return;
            }

            // Panggilan pembayaran hanya untuk transaksi yang masih menunggu bayar (KT-43).
            $baris = $transaksi->pembayaran($integrasi, (string) $pesanan->id_pesanan_pos);

            if ($baris !== [] && $pembayaran->konfirmasiTunai($pesanan, PawoonTransactionService::waktuBayar($baris))) {
                $this->catat($pesanan, 'Kasir menerima pembayaran tunai.');
            }

            return;
        }

        // Pesanan Diterima: uangnya sudah masuk, jadi dihapus kasir hanya dicatat sekali untuk refund manual (KT-46).
        if ($dihapus) {
            if (Cache::add("hapus-lunas:{$pesanan->getKey()}", true, now()->addDay())) {
                Log::warning('pos.transaksi_dihapus_setelah_lunas', ['id_pesanan' => $pesanan->getKey()]);
            }

            return;
        }

        if (PawoonTransactionService::selesai($data) && $pembayaran->selesaikan($pesanan)) {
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
