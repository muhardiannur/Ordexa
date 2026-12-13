<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PosConnectionStatus;
use App\Enums\PosSyncStatus;
use App\Enums\SyncAction;
use App\Jobs\SyncOrderStatusFromPos;
use App\Models\Order;
use App\Models\PosIntegration;
use App\Models\Scopes\TenantScope;
use App\Models\SyncLog;
use App\Notifications\OrderSyncFailedNotification;
use App\Support\NotifikasiOwner;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Terjadwal tiap 5 detik: antrekan SyncOrderStatusFromPos untuk tenant yang punya pesanan di POS
 * yang masih ditunggu (POS-12). Tenant dengan pesanan tunai menunggu bayar dibaca tiap
 * pawoon.poll_interval_aktif detik, tenant lain tiap pawoon.poll_interval_diterima detik. TBD: KT-44.
 * Integrasi yang tidak Terhubung dilewati. Sekalian menandai pengiriman ke POS yang terhenti.
 */
class PollPosTransactions extends Command
{
    protected $signature = 'ordexa:baca-transaksi-pos';

    protected $description = 'Antrekan pembacaan status pesanan dari POS per tenant';

    public function handle(TenantContext $konteks): int
    {
        $this->tandaiTerhenti($konteks);

        // Pesanan yang ditunggu, dikelompokkan per tenant; ada_tunai 1 bila ada yang menunggu bayar tunai.
        $tenant = Order::query()->withoutGlobalScope(TenantScope::class)
            ->whereNotNull('id_pesanan_pos')
            ->whereIn('status_pesanan', [OrderStatus::MenungguPembayaranTunai, OrderStatus::PesananDiterima])
            ->where('waktu_dibuat', '>=', now()->subHours((int) config('pawoon.poll_jendela_jam')))
            ->selectRaw('id_tenant, max(case when status_pesanan = ? then 1 else 0 end) as ada_tunai', [OrderStatus::MenungguPembayaranTunai->value])
            ->groupBy('id_tenant')->get()->pluck('ada_tunai', 'id_tenant');

        $terhubung = PosIntegration::query()->withoutGlobalScope(TenantScope::class)
            ->where('status_koneksi', PosConnectionStatus::Terhubung)->whereIn('id_tenant', $tenant->keys())
            ->pluck('id_tenant')->map(fn ($id): int => (int) $id);

        $jumlah = 0;

        foreach ($terhubung as $idTenant) {
            $detik = (int) config($tenant->get($idTenant) ? 'pawoon.poll_interval_aktif' : 'pawoon.poll_interval_diterima');

            // Jeda per tenant, sedikit di bawah interval supaya jadwal yang meleset beberapa detik tidak melewatkan giliran.
            // Kuncinya dipisah per interval supaya pesanan tunai baru tidak ikut menunggu jeda yang lebih panjang.
            if (! Cache::add("baca-pos:{$idTenant}:{$detik}", true, max(1, $detik - 2))) {
                continue;
            }

            SyncOrderStatusFromPos::dispatch($idTenant);
            $jumlah++;
        }

        $this->info("Pembacaan diantrekan: {$jumlah}");

        return self::SUCCESS;
    }

    /**
     * Pesanan yang masih Mengirim… padahal tidak ada percobaan baru lewat batas waktu: job-nya hilang
     * (antrean gagal, worker mati lama). Ditandai Gagal supaya muncul untuk dikirim ulang Owner,
     * bukan menggantung selamanya. Dicek tiap 5 menit.
     */
    private function tandaiTerhenti(TenantContext $konteks): void
    {
        if (! Cache::add('pos-terhenti', true, 300)) {
            return;
        }

        // Batas waktu percobaan ulang ditambah jeda terpanjang dan sedikit tenggang.
        $batas = now()->subMinutes((int) config('pawoon.retry_deadline') + max([1, ...(array) config('pawoon.retry_delays')]) + 5);

        $tenant = Order::query()->withoutGlobalScope(TenantScope::class)
            ->where('status_sinkron_pos', PosSyncStatus::Mengirim)->where('updated_at', '<', $batas)
            ->distinct()->pluck('id_tenant');

        foreach ($tenant as $idTenant) {
            try {
                $konteks->run((int) $idTenant, function () use ($batas): void {
                    $terhenti = Order::query()->where('status_sinkron_pos', PosSyncStatus::Mengirim)->where('updated_at', '<', $batas)
                        ->whereDoesntHave('logSinkron', fn ($q) => $q->where('waktu', '>=', $batas))->get();

                    foreach ($terhenti as $pesanan) {
                        $pesanan->update(['status_sinkron_pos' => PosSyncStatus::Gagal]);
                        SyncLog::query()->create([
                            'id_pesanan' => $pesanan->getKey(),
                            'jenis_aksi' => SyncAction::KirimPesanan,
                            'status' => PosSyncStatus::Gagal,
                            'jumlah_percobaan' => $pesanan->logSinkron()->where('jenis_aksi', SyncAction::KirimPesanan)->count() + 1,
                            'pesan_galat' => 'Pengiriman terhenti sebelum selesai. Kirim ulang dari dasbor.',
                            'waktu' => now(),
                        ]);
                        rescue(fn () => NotifikasiOwner::kirim(new OrderSyncFailedNotification($pesanan->kode_pesanan, $pesanan->status_pesanan === OrderStatus::MenungguPembayaranTunai)));
                    }
                });
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
