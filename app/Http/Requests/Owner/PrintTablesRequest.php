<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** T-08 Cetak Kode QR: meja terpilih (tanpa pilihan berarti semua) dan isi kartu. */
class PrintTablesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cakupan' => ['sometimes', 'in:semua,pilih'],
            'meja' => ['required_if:cakupan,pilih', 'array', 'max:1000'],
            'meja.*' => ['integer', 'distinct'],
            'nama_usaha' => ['sometimes', 'boolean'],
            'nomor_meja' => ['sometimes', 'boolean'],
            'petunjuk' => ['sometimes', 'boolean'],
            'unduh' => ['sometimes', 'boolean'],
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return ['meja.required_if' => 'Pilih minimal satu meja.'];
    }

    // Isi kartu bawaan semuanya tampil.
    /** @return array{nama_usaha: bool, nomor_meja: bool, petunjuk: bool} */
    public function isiKartu(): array
    {
        return [
            'nama_usaha' => $this->boolean('nama_usaha', true),
            'nomor_meja' => $this->boolean('nomor_meja', true),
            'petunjuk' => $this->boolean('petunjuk', true),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('tables.index');
    }
}
