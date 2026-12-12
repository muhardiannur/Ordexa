<?php

namespace App\Console\Commands;

use App\Enums\PosConnectionStatus;
use App\Enums\TenantStatus;
use App\Models\Menu;
use App\Models\PosIntegration;
use App\Models\Scopes\TenantScope;
use App\Notifications\MenuUnmappedNotification;
use App\Support\NotifikasiOwner;
use App\Support\TenantContext;
use Illuminate\Console\Command;

/**
 * Terjadwal harian: ingatkan Owner bila masih ada menu yang belum punya produk POS (T-15, [Usulan]).
 * Hanya tenant aktif yang POS-nya terhubung, karena tanpa koneksi menu memang belum bisa dipetakan.
 */
class NotifyUnmappedMenus extends Command
{
    protected $signature = 'ordexa:ingatkan-menu-belum-terhubung';

    protected $description = 'Kirim notifikasi menu yang belum terhubung ke produk POS';

    public function handle(TenantContext $konteks): int
    {
        $tenant = PosIntegration::query()->withoutGlobalScope(TenantScope::class)
            ->where('status_koneksi', PosConnectionStatus::Terhubung)
            ->whereHas('tenant', fn ($q) => $q->where('status', TenantStatus::Aktif))
            ->pluck('id_tenant');

        $jumlah = 0;

        foreach ($tenant as $idTenant) {
            $konteks->run((int) $idTenant, function () use (&$jumlah): void {
                $belum = Menu::query()->belumTerpetakan()->count();

                if ($belum > 0) {
                    NotifikasiOwner::kirim(new MenuUnmappedNotification($belum));
                    $jumlah++;
                }
            });
        }

        $this->info("Pengingat menu terkirim ke {$jumlah} tenant.");

        return self::SUCCESS;
    }
}
