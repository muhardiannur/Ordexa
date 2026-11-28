<?php

namespace App\Enums;

/** Peran akun (users.peran). Customer tidak punya akun. */
enum UserRole: string
{
    case SuperAdmin = 'super-admin';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Owner => 'Pemilik',
        };
    }
}
