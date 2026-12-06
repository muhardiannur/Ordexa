<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

/** T-06 Form Item Menu, dipakai untuk tambah dan ubah. */
class SaveMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Harga boleh ditulis "25.000"; baris opsi yang dibiarkan kosong dibuang.
    protected function prepareForValidation(): void
    {
        $ubah = [];

        if ($this->has('harga')) {
            $ubah['harga'] = $this->angka($this->input('harga'));
        }

        if ($this->has('grup')) {
            $ubah['grup'] = collect(is_array($this->input('grup')) ? $this->input('grup') : [])
                ->filter(fn ($grup): bool => is_array($grup))
                ->map(function (array $grup): array {
                    $grup['wajib'] = filter_var($grup['wajib'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $grup['opsi'] = collect(is_array($grup['opsi'] ?? null) ? $grup['opsi'] : [])
                        ->filter(fn ($opsi): bool => is_array($opsi) && (filled($opsi['nama_opsi'] ?? null) || filled($opsi['tambahan_harga'] ?? null)))
                        ->map(fn (array $opsi): array => ['tambahan_harga' => $this->angka($opsi['tambahan_harga'] ?? 0) ?? 0] + $opsi)
                        ->values()->all();

                    return $grup;
                })
                ->filter(fn (array $grup): bool => filled($grup['nama_grup'] ?? null) || $grup['opsi'] !== [])
                ->values()->all();
        }

        $this->merge($ubah);
    }

    public function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:150'],
            // "__baru" adalah penanda pilihan "Kategori baru" di form, bukan nama kategori.
            'kategori' => ['required', 'string', 'max:100', 'not_in:__baru'],
            // TBD: KT-111 menu manual minimal Rp1 supaya tidak bisa dipesan gratis.
            'harga' => ['required', 'integer', 'min:1', 'max:100000000'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            // Disajikan dari folder publik, jadi hanya PNG dan JPG. TBD: KT-72.
            'foto' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'tersedia' => ['sometimes', 'boolean'],
            'id_produk_pos' => ['sometimes', 'nullable', 'string', 'max:64'],
            'grup' => ['sometimes', 'array', 'max:10'],
            'grup.*.id_grup' => ['nullable', 'integer'],
            // Penanda grup yang berasal dari pratinjau produk Pawoon.
            'grup.*.asal' => ['nullable', 'in:varian,pawoon'],
            'grup.*.id_grup_pos' => ['nullable', 'string', 'max:64'],
            'grup.*.opsi.*.id_opsi_pos' => ['nullable', 'string', 'max:64'],
            'grup.*.opsi.*.id_produk_pos' => ['nullable', 'string', 'max:64'],
            'pratinjau_produk' => ['sometimes', 'nullable', 'string', 'max:64'],
            'grup.*.nama_grup' => ['required', 'string', 'max:100'],
            'grup.*.wajib' => ['required', 'boolean'],
            'grup.*.opsi' => ['required', 'array', 'min:1', 'max:30'],
            'grup.*.opsi.*.id_opsi' => ['nullable', 'integer'],
            'grup.*.opsi.*.nama_opsi' => ['required', 'string', 'max:100'],
            'grup.*.opsi.*.tambahan_harga' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        return [
            'kategori.not_in' => 'Ketik nama kategori baru.',
            'harga.min' => 'Harga harus lebih dari Rp0.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.image' => 'Foto harus berupa gambar PNG atau JPG.',
            'foto.mimes' => 'Foto harus berupa gambar PNG atau JPG.',
            'grup.max' => 'Maksimal 10 grup opsi.',
            'grup.*.nama_grup.required' => 'Isi nama grup opsi.',
            'grup.*.opsi.required' => 'Tambahkan minimal satu opsi di grup ini.',
            'grup.*.opsi.min' => 'Tambahkan minimal satu opsi di grup ini.',
            'grup.*.opsi.*.nama_opsi.required' => 'Isi nama opsi.',
            'grup.*.opsi.*.tambahan_harga.integer' => 'Tambahan harga harus berupa angka.',
        ];
    }

    public function attributes(): array
    {
        return ['nama_menu' => 'nama menu', 'kategori' => 'kategori', 'harga' => 'harga', 'deskripsi' => 'deskripsi'];
    }

    // Hanya pola ribuan yang dirapikan; bentuk lain dibiarkan supaya ditolak validasi.
    private function angka(mixed $nilai): mixed
    {
        if (! is_string($nilai)) {
            return $nilai;
        }

        $nilai = trim((string) preg_replace('/^rp\s*/i', '', trim($nilai)));

        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $nilai)) {
            return str_replace('.', '', $nilai);
        }

        return $nilai === '' ? null : $nilai;
    }
}
