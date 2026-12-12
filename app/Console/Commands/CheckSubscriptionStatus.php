<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Notifications\SubscriptionReminderNotification;
use App\Support\MasaLangganan;
use App\Support\NotifikasiOwner;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Throwable;

/**
 * Terjadwal harian 01.00: evaluasi langganan tiap tenant. Aktif lewat tanggal berakhir menjadi Masa Tenggang
 * (3 hari, KT-11), lalu Berakhir; masa coba langsung Berakhir. Pengingat T-15 dan email dikirim 7 hari sebelum berakhir (KT-12) dan
 * saat masuk Masa Tenggang (masa coba: saat berakhir), masing-masing satu kali per langganan. Aman dijalankan ulang.
 */
class CheckSubscriptionStatus extends Command
{
    protected $signature = 'ordexa:periksa-langganan';

    protected $description = 'Evaluasi status langganan dan kirim pengingat';

    public function handle(TenantContext $konteks): int
    {
        $berubah = 0;
        $diingatkan = 0;

        $konteks->forEachTenant(function (Tenant $tenant) use (&$berubah, &$diingatkan): void {
            // Satu tenant bermasalah tidak boleh menghentikan tenant lain.
            try {
                [$a, $b] = $this->periksa($tenant);
                $berubah += $a;
                $diingatkan += $b;
            } catch (Throwable $e) {
                report($e);
            }
        });

        $this->info("Status berubah: {$berubah}, pengingat terkirim: {$diingatkan}.");

        return self::SUCCESS;
    }

    // Satu tenant: ubah status langganan yang berjalan, lalu kirim pengingat yang jatuh tempo.
    /** @return array{0: int, 1: int} */
    private function periksa(Tenant $tenant): array
    {
        $langganan = Subscription::query()->whereIn('status', [SubscriptionStatus::Aktif, SubscriptionStatus::MasaTenggang])
            ->orderByDesc('tanggal_berakhir')->orderByDesc('id_langganan')->first();

        if ($langganan === null) {
            return [0, 0];
        }

        $berubah = 0;
        $diingatkan = 0;
        $seharusnya = MasaLangganan::statusPada($langganan);

        if ($seharusnya !== $langganan->status) {
            $langganan->update(['status' => $seharusnya]);
            $berubah = 1;

            if ($seharusnya === SubscriptionStatus::MasaTenggang) {
                $diingatkan += $this->ingatkan($tenant, $langganan, SubscriptionReminderNotification::MASA_TENGGANG);
            } elseif ($seharusnya === SubscriptionStatus::Berakhir && $langganan->masa_coba) {
                // Masa coba langsung berakhir tanpa tenggang, jadi dikabari di sini.
                $diingatkan += $this->ingatkan($tenant, $langganan, SubscriptionReminderNotification::COBA_BERAKHIR);
            }
        } elseif (MasaLangganan::akanBerakhir($langganan)) {
            $diingatkan += $this->ingatkan($tenant, $langganan, SubscriptionReminderNotification::AKAN_BERAKHIR);
        }

        return [$berubah, $diingatkan];
    }

    // Satu pengingat per langganan dan tahap; tenant yang ditangguhkan atau dinonaktifkan tidak diingatkan.
    private function ingatkan(Tenant $tenant, Subscription $langganan, string $tahap): int
    {
        $kunci = SubscriptionReminderNotification::kunci((int) $langganan->getKey(), $tahap);

        if ($tenant->status !== TenantStatus::Aktif || NotifikasiOwner::sudahAda($kunci)) {
            return 0;
        }

        NotifikasiOwner::kirim(new SubscriptionReminderNotification(
            $tahap,
            (int) $langganan->getKey(),
            $langganan->tanggal_berakhir,
            MasaLangganan::akhirTenggang($langganan),
            $langganan->paket?->nama_paket,
            $langganan->masa_coba,
        ));

        return 1;
    }
}
