<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** P-05. Dibatasi 5 permintaan per IP per menit, terdaftar atau tidak emailnya. */
class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:255']];
    }

    /** @throws ValidationException */
    public function throttle(): void
    {
        $key = 'lupa-sandi:'.$this->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('passwords.throttled')]);
        }

        RateLimiter::hit($key);
    }
}
