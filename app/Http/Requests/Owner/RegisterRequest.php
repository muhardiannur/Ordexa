<?php

namespace App\Http\Requests\Owner;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** P-02. Email unik; akun yang belum dibayar di sesi ini boleh dikirim ulang dengan email sama. */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $unik = Rule::unique(User::class, 'email');
        $tenant = $this->session()->get('daftar.tenant');

        if ($tenant !== null) {
            $unik->where(fn ($query) => $query->where(fn ($q) => $q->whereNull('id_tenant')->orWhere('id_tenant', '!=', $tenant)));
        }

        return [
            'nama_usaha' => ['required', 'string', 'max:150'],
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', $unik],
            // bcrypt hanya membaca 72 byte pertama.
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'setuju' => ['accepted'],
        ];
    }
}
