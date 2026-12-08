<?php

namespace App\Http\Requests\Customer;

use App\Services\Order\Keranjang;
use Illuminate\Foundation\Http\FormRequest;

/** C-02 "Tambah ke Keranjang". Harga tidak diterima dari pelanggan. */
class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Menu, pilihan opsi, jumlah, dan catatan item.
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_menu' => ['required', 'integer'],
            'opsi' => ['nullable', 'array', 'max:100'],
            'opsi.*' => ['integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.Keranjang::MAKS_JUMLAH],
            'catatan' => ['nullable', 'string', 'max:100'],
        ];
    }
}
