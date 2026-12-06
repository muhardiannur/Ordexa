<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** T-07 Tambah Meja: hanya jumlah. Batas kuota diperiksa di controller dalam transaksi. */
class StoreTablesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['jumlah' => ['required', 'integer', 'min:1', 'max:1000']];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return [
            'jumlah.required' => 'Isi jumlah meja.',
            'jumlah.integer' => 'Jumlah meja harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah meja minimal 1.',
            'jumlah.max' => 'Jumlah meja terlalu besar.',
        ];
    }
}
