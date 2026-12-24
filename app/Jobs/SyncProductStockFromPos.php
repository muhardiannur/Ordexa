<?php

namespace App\Jobs;

use App\Enums\PosConnectionStatus;
use App\Jobs\Middleware\UseTenant;
use App\Models\PosIntegration;
use App\Services\Menu\HargaMenu;
use App\Services\Menu\PelengkapMenu;
use App\Services\Pawoon\PawoonException;
use App\Services\Pawoon\PawoonProductService;
use App\Support\PemberitahuanHarga;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Baca stok dan harga produk satu tenant dari Pawoon (KT-117, KT-126). Dipicu jadwal tiap 15 detik dan
 * sesudah pesanan terkirim atau tunai dikonfirmasi. Pawoon tetap satu-satunya sumber stok dan harga menu
 * terpetakan; Ordexa hanya menyalin angkanya.
 */
class SyncProductStockFromPos implements ShouldQueue
{
    use Queueable;

    // Pembacaan berikutnya sudah dijadwalkan, jadi tidak perlu diulang.
    public int $tries = 1;

    public int $timeout = 80;

    // Harga varian dan opsi tambahan butuh panggilan per produk, jadi cukup sekali per sekian detik.
    private const JEDA_HARGA_RINCI = 60;

    public function __construct(public readonly int $idTenant) {}

    /** @return list<object> */
    public function middleware(): array
    {
        // Pembacaan yang tumpang tindih untuk tenant yang sama dilewati, tanpa diantrekan ulang.
        return [new UseTenant($this->idTenant), (new WithoutOverlapping("baca-stok-{$this->idTenant}"))->dontRelease()->expireAfter(120)];
    }

    // Hanya untuk integrasi yang terhubung dan sudah punya outlet.
    public function handle(PawoonProductService $produk, HargaMenu $harga, PelengkapMenu $pelengkap): void
    {
        $integrasi = PosIntegration::query()->first();

        if ($integrasi === null || $integrasi->status_koneksi !== PosConnectionStatus::Terhubung || blank($integrasi->id_outlet_pos)) {
            return;
        }

        try {
            $produk->segarkanStok($integrasi);

            $rinci = Cache::add("harga-rinci:{$this->idTenant}", true, self::JEDA_HARGA_RINCI);

            if ($rinci) {
                $produk->segarkanHargaVarian($integrasi);
            }

            // Menu terpetakan disamakan, lalu namanya disimpan untuk banner T-05 dan T-14.
            PemberitahuanHarga::catat([...$harga->selaraskan(), ...($rinci ? $pelengkap->samakanHargaTambahan() : [])]);
        } catch (PawoonException $e) {
            // Galat kredensial sudah menandai koneksi Gagal; gangguan lain dicoba lagi di jadwal berikutnya.
            Log::warning('pos.baca_stok_gagal', ['id_tenant' => $this->idTenant, 'galat' => $e->getMessage()]);
        }
    }
}
