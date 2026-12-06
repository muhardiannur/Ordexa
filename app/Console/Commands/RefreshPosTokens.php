<?php

namespace App\Console\Commands;

use App\Enums\PosConnectionStatus;
use App\Models\PosIntegration;
use App\Models\Scopes\TenantScope;
use App\Services\Pawoon\PawoonAuthService;
use App\Services\Pawoon\PawoonException;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Throwable;

/**
 * Harian: perpanjang token Pawoon yang mendekati kedaluwarsa dan coba pulihkan koneksi Gagal.
 * Integrasi Nonaktif dan Belum terhubung dilewati (kredensialnya kosong).
 */
class RefreshPosTokens extends Command
{
    protected $signature = 'ordexa:perpanjang-token-pos';

    protected $description = 'Perpanjang token akses Pawoon yang hampir kedaluwarsa';

    // Dikerjakan satu tenant demi satu tenant; galat satu tenant tidak menghentikan yang lain.
    public function handle(PawoonAuthService $auth, TenantContext $konteks): int
    {
        $batas = now()->addDays((int) config('pawoon.token_refresh_days'));

        // Daftar lintas tenant, jadi scope tenant sengaja dilepas.
        $daftar = PosIntegration::query()->withoutGlobalScope(TenantScope::class)
            ->whereIn('status_koneksi', [PosConnectionStatus::Terhubung, PosConnectionStatus::Gagal])
            ->whereNotNull('secret_key_terenkripsi')
            ->where(fn ($query) => $query->where('status_koneksi', PosConnectionStatus::Gagal)
                ->orWhereNull('token_kedaluwarsa')
                ->orWhere('token_kedaluwarsa', '<=', $batas))
            ->get();

        $berhasil = 0;

        foreach ($daftar as $integrasi) {
            try {
                $konteks->run($integrasi->id_tenant, fn () => $auth->perpanjang($integrasi));
                $berhasil++;
            } catch (PawoonException $e) {
                // Pesan PawoonException sudah bebas kredensial dan token.
                $this->warn("Tenant {$integrasi->id_tenant}: {$e->getMessage()}");
            } catch (Throwable $e) {
                report($e);
                $this->error("Tenant {$integrasi->id_tenant}: gagal diproses, lihat log.");
            }
        }

        $this->info("Token diperpanjang: {$berhasil} dari {$daftar->count()}.");

        return self::SUCCESS;
    }
}
