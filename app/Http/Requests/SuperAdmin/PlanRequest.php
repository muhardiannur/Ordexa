<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** S-04 form paket (drawer buat dan ubah). Kosongkan batas menu atau meja untuk "Tanpa batas". */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var SubscriptionPlan|null $paket */
        $paket = $this->route('paket') !== null ? SubscriptionPlan::query()->find($this->route('paket')) : null;

        return [
            'nama_paket' => ['required', 'string', 'max:50', Rule::unique('subscription_plans', 'nama_paket')->ignore($paket?->id_paket, 'id_paket')],
            'harga' => ['required', 'integer', 'min:1', 'max:100000000'],
            'durasi' => ['required', 'integer', 'min:1', 'max:36'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'maks_menu' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'maks_meja' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'laporan_penjualan' => ['nullable', 'boolean'],
            'ekspor' => ['nullable', 'boolean'],
            'populer' => ['nullable', 'boolean'],
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'nama_paket.unique' => 'Nama paket ini sudah dipakai.',
            'nama_paket.max' => 'Nama paket terlalu panjang. Maksimal 50 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga harus lebih dari Rp0.',
            'durasi.required' => 'Durasi wajib diisi.',
            'durasi.min' => 'Durasi minimal 1 bulan.',
            'maks_menu.min' => 'Batas menu minimal 1. Kosongkan untuk tanpa batas.',
            'maks_meja.min' => 'Batas meja minimal 1. Kosongkan untuk tanpa batas.',
        ];
    }

    // Isian paket siap simpan, termasuk batas_fitur JSON; integrasi POS selalu termasuk (KT-10).
    /** @return array<string, mixed> */
    public function paket(): array
    {
        $v = $this->validated();

        return [
            'nama_paket' => trim($v['nama_paket']),
            'harga' => (int) $v['harga'],
            'durasi' => (int) $v['durasi'],
            'deskripsi' => ($v['deskripsi'] ?? '') === '' ? null : trim($v['deskripsi']),
            'populer' => $this->boolean('populer'),
            'batas_fitur' => [
                'maks_menu' => isset($v['maks_menu']) ? (int) $v['maks_menu'] : null,
                'maks_meja' => isset($v['maks_meja']) ? (int) $v['maks_meja'] : null,
                'integrasi_pos' => true,
                'laporan_penjualan' => $this->boolean('laporan_penjualan'),
                'ekspor' => $this->boolean('ekspor'),
            ],
        ];
    }
}
