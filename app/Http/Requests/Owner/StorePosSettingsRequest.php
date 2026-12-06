<?php

namespace App\Http\Requests\Owner;

use App\Support\SetupAwal;
use Illuminate\Foundation\Http\FormRequest;

/**
 * T-04 langkah 2: ketiga pilihan wajib, termasuk metode bayar QRIS (KT-98). Kecocokan dengan
 * daftar di Pawoon diperiksa di controller karena daftarnya harus diambil dari Pawoon.
 */
class StorePosSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_outlet' => ['required', 'string', 'max:64'],
            'id_tipe_penjualan' => ['required', 'string', 'max:64'],
            'id_metode_bayar' => ['required', 'string', 'max:64'],
        ];
    }

    // Galat selalu kembali ke langkah pilih outlet.
    protected function getRedirectUrl(): string
    {
        return SetupAwal::tujuan($this, 'pos.index', ['langkah' => 'outlet']);
    }
}
