<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Jobs\Middleware\UseTenant;
use App\Models\Order;
use App\Models\PosIntegration;
use App\Models\SyncLog;
use App\Notifications\OrderSyncFailedNotification;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonOrderService;
use App\Services\Pawoon\PawoonTransactionService;
use App\Support\NotifikasiOwner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim satu pesanan ke POS Pawoon (POS-6, POS-7, POS-9, POS-10). Butuh queue worker berjalan.
 *
 * Gagal sementara diulang dengan jeda dari config pawoon.retry_delays sampai pawoon.retry_deadline
 * menit sejak pengiriman pertama, lalu status sinkron menjadi Gagal. Galat kredensial dan
 * pesanan yang tidak bisa disusun tidak diulang. TBD: KT-42.
 *
 * Tidak pernah mengirim dua kali: bila id_pesanan_pos sudah ada pesanan dilewati, kode pesanan
 * sama di setiap percobaan, dan sebelum percobaan ulang POS dicari dulu lewat kode pesanan.
 */
class SendOrderToPos implements ShouldQueue
{
    use Queueable;

    // Tanpa batas jumlah percobaan: batasnya waktu (retry_deadline), dihitung di handle().
    public int $tries = 0;

    // Di bawah retry_after antrean (90 detik) supaya job yang sedang jalan tidak diambil worker lain.
    public int $timeout = 80;

    // sekali: kirim ulang manual dari Owner, satu percobaan tanpa ulangan otomatis.
    public function __construct(
        public readonly int $idTenant,
        public readonly int $idPesanan,
        public readonly bool $sekali = false,
        public ?int $mulai = null,
    ) {
        $this->mulai ??= now()->getTimestamp();
    }

    // Tandai Mengirim lalu antrekan, supaya Owner dan Customer langsung melihat statusnya.
    // Pesanan yang sudah ada di POS tidak diubah statusnya.
    public static function antrekan(Order $pesanan, bool $sekali = false): void
    {
        if (blank($pesanan->id_pesanan_pos)) {
            $pesanan->update(['status_sinkron_pos' => PosSyncStatus::Mengirim]);
        }

        static::dispatch((int) $pesanan->id_tenant, (int) $pesanan->getKey(), $sekali);
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new UseTenant($this->idTenant)];
    }

    // Satu pesanan hanya dikirim satu proses pada satu waktu.
    public function handle(PawoonOrderService $pawoon, PawoonTransactionService $transaksi): void
    {
        $kunci = Cache::lock("kirim-pos:{$this->idPesanan}", 120);

        if (! $kunci->get()) {
            $this->release(15);

            return;
        }

        try {
            $this->kirim($pawoon, $transaksi);
        } finally {
            $kunci->release();
        }
    }

    // Satu putaran pengiriman: periksa kelayakan, kirim, lalu catat hasilnya.
    private function kirim(PawoonOrderService $pawoon, PawoonTransactionService $transaksi): void
    {
        $pesanan = Order::query()->with(['item', 'pembayaran'])->find($this->idPesanan);

        // Yang belum lunas (QRIS) atau sudah dibatalkan tidak diteruskan ke POS.
        if ($pesanan === null || ! in_array($pesanan->status_pesanan, [OrderStatus::MenungguPembayaranTunai, OrderStatus::PesananDiterima, OrderStatus::Selesai], true)) {
            return;
        }

        // Sudah ada di POS: tidak dikirim lagi.
        if (filled($pesanan->id_pesanan_pos)) {
            $this->catatPembayaranSusulan($pesanan);
            $pesanan->status_sinkron_pos === PosSyncStatus::Berhasil || $pesanan->update(['status_sinkron_pos' => PosSyncStatus::Berhasil]);

            return;
        }

        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null || ! in_array($integrasi->status_koneksi, [PosConnectionStatus::Terhubung, PosConnectionStatus::Gagal], true)) {
            $this->catatGagal($pesanan, 'POS belum terhubung atau sudah diputus.', ulang: false);

            return;
        }

        $percobaan = $this->percobaanKe($pesanan);
        $pesanan->status_sinkron_pos === PosSyncStatus::Mengirim || $pesanan->update(['status_sinkron_pos' => PosSyncStatus::Mengirim]);

        $qris = $this->bayarQris($pesanan);

        try {
            // Percobaan ulang: pengiriman sebelumnya mungkin sebenarnya sampai.
            $idPos = $percobaan > 1 ? $transaksi->cariPesanan($integrasi, $pesanan) : null;
            $ditemukan = $idPos !== null;
            $idPos ??= $pawoon->kirim($integrasi, $pesanan, $qris);
        } catch (PawoonException $e) {
            $this->catatGagal($pesanan, $e->getMessage(), ulang: $e->bisaDiulang(), percobaan: $percobaan);

            return;
        } catch (Throwable $e) {
            // Pesan galat internal bisa memuat data yang tidak boleh masuk log sinkronisasi.
            report($e);
            $this->catatGagal($pesanan, 'Galat tak terduga saat mengirim ke POS. Lihat log aplikasi.', ulang: true, percobaan: $percobaan);

            return;
        }

        DB::transaction(function () use ($pesanan, $idPos, $percobaan, $qris, $ditemukan, $integrasi): void {
            $pesanan->update(['id_pesanan_pos' => $idPos, 'status_sinkron_pos' => PosSyncStatus::Berhasil]);
            $this->catat($pesanan, SyncAction::KirimPesanan, PosSyncStatus::Berhasil, $percobaan, $ditemukan ? 'Pesanan sudah ada di POS (ditemukan lewat kode pesanan).' : null);

            if ($qris && ! $ditemukan) {
                $this->catat($pesanan, SyncAction::KirimPembayaran, PosSyncStatus::Berhasil, $percobaan);
            }

            // Untuk blok Status sistem di T-01.
            PosIntegration::query()->whereKey($integrasi->getKey())->update(['terakhir_sinkron' => now()]);
        });

        // Stok di POS berkurang karena pesanan ini; baca ulang supaya menu yang habis langsung terkunci (KT-117).
        rescue(fn () => SyncProductStockFromPos::dispatch($this->idTenant)->delay(now()->addSeconds(5)));
    }

    // QRIS lunas lebih dulu daripada tunai: hanya bila ada pembayaran QRIS yang sudah Dibayar.
    private function bayarQris(Order $pesanan): bool
    {
        return $pesanan->pembayaran->contains(fn ($p): bool => $p->metode === PaymentMethod::Qris && $p->status_pembayaran === PaymentStatus::Dibayar);
    }

    // Pesanan tunai sudah masuk POS sebagai belum dibayar, lalu pelanggan membayar lewat QRIS.
    // Submit Order tidak bisa menambah pembayaran ke transaksi yang sudah ada, jadi dicatat sekali
    // untuk dilihat pengembang dan kasir perlu menyesuaikan di POS. TBD: sinkron-pos 4.
    private function catatPembayaranSusulan(Order $pesanan): void
    {
        $sudahDicatat = $pesanan->logSinkron()->where('jenis_aksi', SyncAction::KirimPembayaran)->exists();

        if ($sudahDicatat || ! $this->bayarQris($pesanan)) {
            return;
        }

        Log::warning('pos.qris_setelah_tunai', ['id_pesanan' => $pesanan->getKey()]);
        $this->catat($pesanan, SyncAction::KirimPembayaran, PosSyncStatus::Gagal, 1, 'Pesanan sudah ada di POS sebagai belum dibayar, lalu dibayar QRIS. Pembayaran tidak bisa ditambahkan lewat API; kasir perlu menyesuaikan di POS.');
    }

    // Catat percobaan yang gagal, lalu jadwalkan ulang atau tetapkan Gagal.
    private function catatGagal(Order $pesanan, string $pesan, bool $ulang, ?int $percobaan = null): void
    {
        $percobaan ??= $this->percobaanKe($pesanan);
        $this->catat($pesanan, SyncAction::KirimPesanan, PosSyncStatus::Gagal, $percobaan, $pesan);

        $batas = (int) config('pawoon.retry_deadline');
        $lewat = now()->getTimestamp() >= $this->mulai + $batas * 60;

        if ($ulang && ! $this->sekali && ! $lewat) {
            $jeda = (array) config('pawoon.retry_delays');
            $menit = $jeda === [] ? 1 : (int) $jeda[min($percobaan - 1, count($jeda) - 1)];
            // Tetap Mengirim… selama masih diulang.
            $this->release(max(1, $menit) * 60);

            return;
        }

        $pesanan->update(['status_sinkron_pos' => PosSyncStatus::Gagal]);
        // Owner diberi tahu (T-15); gagal memberi tahu tidak mengubah hasil pengiriman.
        rescue(fn () => NotifikasiOwner::kirim(new OrderSyncFailedNotification($pesanan->kode_pesanan, $pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai)));
    }

    // Percobaan ke berapa, dihitung dari catatan sinkronisasi supaya benar juga di antara kirim ulang manual.
    private function percobaanKe(Order $pesanan): int
    {
        return $pesanan->logSinkron()->where('jenis_aksi', SyncAction::KirimPesanan)->count() + 1;
    }

    // Satu baris log_sinkronisasi. Pesan galat sudah bebas kredensial dan token.
    private function catat(Order $pesanan, SyncAction $aksi, PosSyncStatus $status, int $percobaan, ?string $pesan = null): void
    {
        SyncLog::query()->create([
            'id_pesanan' => $pesanan->getKey(),
            'jenis_aksi' => $aksi,
            'status' => $status,
            'jumlah_percobaan' => $percobaan,
            'pesan_galat' => $pesan === null ? null : mb_substr($pesan, 0, 1000),
            'waktu' => now(),
        ]);
    }
}
