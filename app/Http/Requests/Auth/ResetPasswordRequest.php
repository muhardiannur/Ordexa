<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** P-07. Minimal 8 karakter, sama dengan petunjuk di layar. */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            // bcrypt hanya membaca 72 byte pertama.
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }
}
