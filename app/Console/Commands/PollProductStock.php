<?php

namespace App\Console\Commands;

use App\Enums\PosConnectionStatus;
use App\Jobs\SyncProductStockFromPos;
use App\Models\MenuPosMapping;
use App\Models\PosIntegration;
use App\Models\Scopes\TenantScope;
use Illuminate\Console\Command;

/**
 * Terjadwal tiap 15 detik: antrekan SyncProductStockFromPos untuk tenant yang POS-nya terhubung
 * dan punya menu terpetakan (KT-117). Integrasi yang tidak Terhubung dilewati.
 */
class PollProductStock extends Command
{
    protected $signature = 'ordexa:baca-stok-pos';

    protected $description = 'Antrekan pembacaan stok produk dari POS per tenant';

    public function handle(): int
    {
        // Tenant yang sudah memetakan menu ke produk POS; yang belum punya menu tidak perlu dibaca.
        $punyaPemetaan = MenuPosMapping::query()->withoutGlobalScope(TenantScope::class)->distinct()->pluck('id_tenant');

        $terhubung = PosIntegration::query()->withoutGlobalScope(TenantScope::class)
            ->where('status_koneksi', PosConnectionStatus::Terhubung)->whereNotNull('id_outlet_pos')
            ->whereIn('id_tenant', $punyaPemetaan)->pluck('id_tenant');

        foreach ($terhubung as $idTenant) {
            SyncProductStockFromPos::dispatch((int) $idTenant);
        }

        $this->info("Pembacaan stok diantrekan: {$terhubung->count()}");

        return self::SUCCESS;
    }
}
