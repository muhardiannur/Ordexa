<?php

namespace App\Http\Requests\Auth;

use App\Enums\TenantStatus;
use App\Models\User;
use App\Support\LoginAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * P-04. Galat isian per field; gagal masuk dikirim dengan kunci "auth" (alert di atas form).
 * Batas percobaan: 5 per email + IP per menit, dan 30 per IP per menit.
 */
class LoginRequest extends FormRequest
{
    private const PER_ACCOUNT = 5;

    private const PER_IP = 30;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Mengembalikan null bila kata sandinya benar tetapi pendaftaran belum dibayar: Owner
     * diteruskan ke P-03 tanpa masuk (TBD: KT-20).
     *
     * @throws ValidationException
     */
    public function authenticate(): ?User
    {
        $account = 'masuk:'.Str::transliterate(Str::lower((string) $this->input('email'))).'|'.$this->ip();
        $address = 'masuk-ip:'.$this->ip();

        foreach ([$account => self::PER_ACCOUNT, $address => self::PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $this->refuse(__('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));
            }
        }

        $credentials = $this->only('email', 'password');

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($account);
            RateLimiter::hit($address);
            $this->refuse(__('auth.failed'));
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();

        if ($user->isOwner() && $user->tenant?->status === TenantStatus::MenungguPembayaran) {
            RateLimiter::clear($account);
            $this->session()->put('daftar.tenant', $user->id_tenant);

            return null;
        }

        // Status tenant baru diperiksa sesudah kata sandi benar, supaya tidak bisa ditebak orang lain.
        if (($reason = LoginAccess::refusal($user)) !== null) {
            $this->refuse($reason);
        }

        RateLimiter::clear($account);
        Auth::login($user);

        return $user;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['auth' => $message]);
    }
}
