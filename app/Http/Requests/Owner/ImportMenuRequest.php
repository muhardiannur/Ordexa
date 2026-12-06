<?php

namespace App\Http\Requests\Owner;

use App\Support\SetupAwal;
use Illuminate\Foundation\Http\FormRequest;

/** Modal Impor Menu dari Pawoon (MNU-7): daftar produk yang dipilih. */
class ImportMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produk' => ['required', 'array', 'min:1', 'max:500'],
            'produk.*' => ['required', 'string', 'max:64', 'distinct'],
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return ['produk.required' => 'Pilih minimal satu produk.'];
    }

    // Galat kembali ke T-05 dengan modal impor dibuka lagi.
    protected function getRedirectUrl(): string
    {
        return SetupAwal::tujuan($this, 'menu.index', ['impor' => 1]);
    }
}
