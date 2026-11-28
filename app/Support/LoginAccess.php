<?php

namespace App\Support;

use App\Enums\TenantStatus;
use App\Models\User;
use Illuminate\Support\Str;

/** Siapa yang boleh memakai dasbor, dan ke mana sesudah masuk (login-sandi.md 3). */
final class LoginAccess
{
    /** Pesan penolakan untuk akun ini, atau null bila boleh masuk. Alasan internal tidak disebut. */
    public static function refusal(User $user): ?string
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        return match ($user->tenant?->status) {
            TenantStatus::Aktif => null,
            // Saat masuk, status ini diteruskan ke P-03 (LoginRequest); pesan ini untuk sesi yang sudah masuk.
            TenantStatus::MenungguPembayaran => __('auth.tenant_unpaid'),
            default => __('auth.tenant_inactive'),
        };
    }

    public static function home(User $user): string
    {
        return $user->isSuperAdmin() ? route('admin.dashboard') : route('dashboard');
    }

    /** Halaman yang tadi dituju, hanya bila memang bagian dari area peran ini. */
    public static function destination(User $user, ?string $intended): string
    {
        if ($intended !== null) {
            $path = (string) parse_url($intended, PHP_URL_PATH);
            $path = Str::after($path, rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/'));
            $area = $user->isSuperAdmin() ? '/admin' : '/dashboard';

            if (str_starts_with($intended, rtrim(url('/'), '/').'/') && ($path === $area || str_starts_with($path, $area.'/'))) {
                return $intended;
            }
        }

        return self::home($user);
    }
}
