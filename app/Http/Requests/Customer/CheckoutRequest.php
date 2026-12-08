<?php

namespace App\Http\Requests\Customer;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** C-04: email wajib (ORD-6) dan metode QRIS atau bayar di kasir. */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Email disimpan huruf kecil supaya riwayat mudah dicocokkan.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc,filter', 'max:255'],
            'metode' => ['required', Rule::enum(PaymentMethod::class)],
            'catatan' => ['nullable', 'string', 'max:100'],
        ];
    }

    // Nama isian di pesan galat.
    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['metode' => 'metode pembayaran'];
    }
}
