<?php

namespace App\View\Composers;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Support\TenantContext;
use Illuminate\View\View;

/** Kartu info sidebar Owner: nama usaha dan "Paket Basic · aktif". Data yang sudah dikirim tidak ditimpa. */
final class DashboardComposer
{
    public function __construct(private readonly TenantContext $context) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user?->isOwner() || array_key_exists('infoName', $view->getData()) || $this->context->id() === null) {
            return;
        }

        $langganan = Subscription::terkini();

        $view->with('infoName', $user->tenant->nama_usaha);

        if ($langganan !== null) {
            $status = $langganan->status === SubscriptionStatus::MasaTenggang ? 'tenggang' : mb_strtolower($langganan->status->label());
            $view->with('infoDescription', 'Paket '.$langganan->paket->nama_paket.' · '.$status);
        }
    }
}
