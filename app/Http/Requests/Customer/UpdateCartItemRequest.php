<?php

namespace App\Http\Requests\Customer;

use App\Services\Order\Keranjang;
use Illuminate\Foundation\Http\FormRequest;

/** C-03: ubah jumlah atau catatan satu baris keranjang. */
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Hanya isian yang dikirim yang diubah.
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'jumlah' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.Keranjang::MAKS_JUMLAH],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
