<?php

namespace App\Jobs;

use App\Enums\PosConnectionStatus;
use App\Jobs\Middleware\UseTenant;
use App\Models\PosIntegration;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;

/**
 * Baca stok produk satu tenant dari Pawoon (KT-117). Dipicu jadwal tiap 15 detik dan sesudah pesanan
 * terkirim atau tunai dikonfirmasi, supaya menu yang stoknya habis langsung dikunci. Pawoon tetap
 * satu-satunya sumber stok; Ordexa hanya menyalin angkanya.
 */
class SyncProductStockFromPos implements ShouldQueue
{
    use Queueable;

    // Pembacaan berikutnya sudah dijadwalkan, jadi tidak perlu diulang.
    public int $tries = 1;

    public int $timeout = 80;

    public function __construct(public readonly int $idTenant) {}

    /** @return list<object> */
    public function middleware(): array
    {
        // Pembacaan yang tumpang tindih untuk tenant yang sama dilewati, tanpa diantrekan ulang.
        return [new UseTenant($this->idTenant), (new WithoutOverlapping("baca-stok-{$this->idTenant}"))->dontRelease()->expireAfter(120)];
    }

    // Hanya untuk integrasi yang terhubung dan sudah punya outlet.
    public function handle(PawoonProductService $produk): void
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null || $integrasi->status_koneksi !== PosConnectionStatus::Terhubung || blank($integrasi->id_outlet_pos)) {
            return;
        }

        try {
            $produk->segarkanStok($integrasi);
        } catch (PawoonException $e) {
            // Galat kredensial sudah menandai koneksi Gagal; gangguan lain dicoba lagi di jadwal berikutnya.
            Log::warning('pos.baca_stok_gagal', ['id_tenant' => $this->idTenant, 'galat' => $e->getMessage()]);
        }
    }
}
