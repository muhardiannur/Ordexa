<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** T-14 "Simpan Pemetaan": pemetaan[id_produk_pos] = id_menu, kosong berarti dilepas. */
class SaveMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pemetaan' => ['required', 'array', 'max:2000'],
            'pemetaan.*' => ['nullable', 'integer'],
        ];
    }

    // Isian dikembalikan sebagai angka atau kosong.
    /** @return array<string|int, int|null> */
    public function pemetaan(): array
    {
        return array_map(fn ($id): ?int => $id === null ? null : (int) $id, $this->validated('pemetaan'));
    }
}
