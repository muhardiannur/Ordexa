<?php

namespace App\Http\Requests\Owner;

use App\Models\Table;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** T-07 Ubah Meja: nama baru unik per tenant; kode QR tidak berubah. */
class UpdateTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Dicek lewat model supaya hanya meja tenant sendiri yang dibandingkan.
            'nomor_meja' => ['required', 'string', 'max:50', function (string $isian, mixed $nilai, Closure $gagal): void {
                $bentrok = Table::query()
                    ->whereRaw('lower(nomor_meja) = ?', [mb_strtolower((string) $nilai)])
                    ->whereKeyNot($this->route('meja')->getKey())
                    ->exists();

                if ($bentrok) {
                    // teks sendiri: tidak ada di Figma
                    $gagal('Nama meja ini sudah dipakai.');
                }
            }],
        ];
    }

    public function attributes(): array
    {
        return ['nomor_meja' => 'nama meja'];
    }
}
