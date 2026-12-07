<?php

namespace App\Http\Requests\Owner;

use App\Http\Requests\Concerns\ChecksCurrentPassword;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** T-16 kartu Data diri. Kata sandi saat ini hanya diminta bila email diganti. */
class UpdateAccountRequest extends FormRequest
{
    use ChecksCurrentPassword;

    public function authorize(): bool
    {
        return true;
    }

    // Email disimpan huruf kecil, sama dengan saat registrasi.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->getKey(), $user->getKeyName())],
            'sandi_saat_ini' => [Rule::requiredIf(fn (): bool => $this->emailBerubah()), 'nullable', 'string', 'max:255'],
        ];
    }

    // Kata sandi baru diperiksa sesudah aturan lain lolos, dan hanya saat email diganti.
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->emailBerubah()) {
                    $this->periksaSandiSaatIni($validator, 'sandi_saat_ini');
                }
            },
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain. Pakai email lain.',
            'sandi_saat_ini.required' => 'Isi kata sandi saat ini untuk mengganti email.',
        ];
    }

    // Beda huruf besar dan kecil saja tidak dianggap ganti email.
    public function emailBerubah(): bool
    {
        $baru = $this->input('email');

        return is_string($baru) && $baru !== Str::lower((string) $this->user()->email);
    }
}
