<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Validator;

/**
 * T-16 Akun Saya. Memeriksa "Kata sandi saat ini" dengan batas percobaan per akun,
 * supaya sesi yang tertinggal terbuka tidak bisa dipakai menebak kata sandi.
 */
trait ChecksCurrentPassword
{
    // Lima kali salah per menit, dihitung bersama untuk ganti email dan ganti kata sandi.
    private const MAKS_SALAH = 5;

    // Tambahkan galat ke isian bila kata sandi salah atau percobaan sudah terlalu banyak.
    protected function periksaSandiSaatIni(Validator $validator, string $isian): void
    {
        // Isian kosong atau formatnya salah sudah punya galat dari aturan biasa.
        if ($validator->errors()->has($isian)) {
            return;
        }

        /** @var User $user */
        $user = $this->user();
        $kunci = 'sandi-akun:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_SALAH)) {
            // teks sendiri: tidak ada di Figma
            $validator->errors()->add($isian, 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');

            return;
        }

        if (! Hash::check((string) $this->input($isian), $user->getAuthPassword())) {
            RateLimiter::hit($kunci);
            $validator->errors()->add($isian, 'Kata sandi saat ini salah.');

            return;
        }

        RateLimiter::clear($kunci);
    }
}
