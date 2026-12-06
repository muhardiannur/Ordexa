<?php

namespace App\Http\Requests\Owner;

use App\Support\SetupAwal;
use Illuminate\Foundation\Http\FormRequest;

/**
 * T-04 langkah 1: Application ID dan Secret Key. Keduanya dikecualikan dari isian lama
 * (bootstrap/app.php) supaya tidak tersimpan di sesi saat validasi gagal.
 */
class StorePosCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'application_id' => ['required', 'string', 'max:255'],
            'secret_key' => ['required', 'string', 'max:255'],
        ];
    }

    // Galat selalu kembali ke form kredensial.
    protected function getRedirectUrl(): string
    {
        return SetupAwal::tujuan($this, 'pos.index', ['ubah' => 1]);
    }
}
