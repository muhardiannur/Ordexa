<?php

namespace App\View\Composers;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Owner\NotificationController;
use App\Models\Subscription;
use App\Support\FiturPaket;
use App\Support\PenandaLangganan;
use App\Support\TenantContext;
use Illuminate\View\View;

/** Kartu info sidebar Owner: nama usaha dan "Paket Basic · aktif". Data yang sudah dikirim tidak ditimpa. */
final class DashboardComposer
{
    public function __construct(private readonly TenantContext $context) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user?->isOwner() || $this->context->id() === null) {
            return;
        }

        // Lonceng dan isi panel T-15 (5 terbaru), kecuali halaman sudah mengirimnya sendiri.
        if (! array_key_exists('hasNewNotification', $view->getData())) {
            $view->with('hasNewNotification', $user->unreadNotifications()->exists());
            $view->with('markAllNotificationsAction', route('notifications.read-all'));
            $view->with('notifikasi', $user->notifications()->latest()->limit(NotificationController::DI_PANEL)->get()
                ->map(fn ($n): array => NotificationController::ringkas($n))->all());
        }

        // Penanda sisa masa aktif (masa coba atau paket berbayar) di sisi kiri top bar.
        $langganan = Subscription::terkini();
        $view->with('penandaLangganan', PenandaLangganan::penanda($langganan));

        if (array_key_exists('infoName', $view->getData())) {
            return;
        }

        // Penanda fitur paket untuk sidebar dan tombol ekspor (KT-10).
        $view->with('fiturLaporan', FiturPaket::punya('laporan_penjualan'));

        $view->with('infoName', $user->tenant->nama_usaha);

        if ($langganan !== null) {
            $status = $langganan->status === SubscriptionStatus::MasaTenggang ? 'tenggang' : mb_strtolower($langganan->status->label());
            $view->with('infoDescription', ($langganan->masa_coba ? 'Masa coba gratis' : 'Paket '.$langganan->paket->nama_paket).' · '.$status);
        }
    }
}
