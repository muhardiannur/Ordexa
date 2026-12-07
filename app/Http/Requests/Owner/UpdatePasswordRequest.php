<?php

namespace App\Http\Requests\Owner;

use App\Http\Requests\Concerns\ChecksCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** T-16 kartu Kata sandi. Minimal 8 karakter, sama dengan registrasi dan P-07. */
class UpdatePasswordRequest extends FormRequest
{
    use ChecksCurrentPassword;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sandi_lama' => ['required', 'string', 'max:255'],
            // bcrypt hanya membaca 72 byte pertama.
            'sandi_baru' => ['required', 'string', 'min:8', 'max:72', 'different:sandi_lama'],
            // Galat ditaruh di isian ulangi, tempat Owner melihat kesalahannya.
            'sandi_baru_confirmation' => ['required', 'string', 'same:sandi_baru'],
        ];
    }

    // Kata sandi lama dicocokkan sesudah aturan lain lolos.
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->periksaSandiSaatIni($validator, 'sandi_lama'),
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return [
            'sandi_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'sandi_baru_confirmation.same' => 'Ulangi kata sandi baru belum sama.',
        ];
    }
}
