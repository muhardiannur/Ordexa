<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Pengirim;

/** Kirim notifikasi T-15 ke semua Owner tenant aktif. Butuh tenant aktif. */
final class NotifikasiOwner
{
    public static function kirim(Notification $notifikasi): void
    {
        $owner = self::owner();

        if ($owner->isNotEmpty()) {
            Pengirim::send($owner, $notifikasi);
        }
    }

    // Apakah salah satu Owner tenant aktif sudah menerima notifikasi dengan kunci ini (supaya pengingat tidak dobel).
    public static function sudahAda(string $kunci): bool
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', (new User)->getMorphClass())
            ->whereIn('notifiable_id', self::owner()->modelKeys())
            ->where('data->kunci', $kunci)
            ->exists();
    }

    // Akun Owner tenant aktif (User sengaja tanpa scope tenant, jadi disaring di sini).
    /** @return Collection<int, User> */
    public static function owner(): Collection
    {
        $idTenant = app(TenantContext::class)->id();

        return $idTenant === null
            ? new Collection
            : User::query()->where('id_tenant', $idTenant)->where('peran', UserRole::Owner)->get();
    }
}
