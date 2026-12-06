<?php

namespace App\Http\Requests\Owner;

use App\Support\JamOperasional;
use Illuminate\Foundation\Http\FormRequest;

/** T-12 Profil Usaha. Tanpa field kontak (I-19); slug tidak bisa diubah (KT-100). */
class UpdateBusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Jam boleh ditulis "08.00" seperti di layar; toggle yang mati tidak terkirim, jadi dianggap libur.
    protected function prepareForValidation(): void
    {
        $jam = $this->input('jam');

        if (! is_array($jam)) {
            return;
        }

        foreach (array_keys(JamOperasional::HARI) as $hari) {
            $baris = is_array($jam[$hari] ?? null) ? $jam[$hari] : [];
            $baris['buka'] = filter_var($baris['buka'] ?? false, FILTER_VALIDATE_BOOLEAN);

            foreach (['mulai', 'selesai'] as $kunci) {
                if (is_string($baris[$kunci] ?? null)) {
                    $baris[$kunci] = str_replace('.', ':', trim($baris[$kunci])) ?: null;
                }
            }

            $jam[$hari] = $baris;
        }

        $this->merge(['jam' => $jam]);
    }

    // Jam buka dan tutup hanya wajib untuk hari yang dibuka.
    public function rules(): array
    {
        $aturan = [
            'nama_usaha' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string', 'max:500'],
            // Logo disajikan dari folder publik, jadi hanya PNG dan JPG (SVG bisa memuat skrip).
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'jam' => ['required', 'array'],
        ];

        foreach (array_keys(JamOperasional::HARI) as $hari) {
            $wajib = $this->input("jam.{$hari}.buka") === true ? 'required' : 'nullable';

            $aturan["jam.{$hari}.buka"] = ['boolean'];
            $aturan["jam.{$hari}.mulai"] = [$wajib, 'date_format:H:i'];
            $aturan["jam.{$hari}.selesai"] = [$wajib, 'date_format:H:i'];

            if ($wajib === 'required') {
                $aturan["jam.{$hari}.selesai"][] = "different:jam.{$hari}.mulai";
            }
        }

        return $aturan;
    }

    // teks sendiri: tidak ada di Figma
    public function messages(): array
    {
        $pesan = [];

        foreach (JamOperasional::HARI as $hari => $label) {
            $pesan["jam.{$hari}.mulai.required"] = "Isi jam buka hari {$label}.";
            $pesan["jam.{$hari}.selesai.required"] = "Isi jam tutup hari {$label}.";
            $pesan["jam.{$hari}.mulai.date_format"] = "Tulis jam buka hari {$label} seperti 08.00.";
            $pesan["jam.{$hari}.selesai.date_format"] = "Tulis jam tutup hari {$label} seperti 22.00.";
            $pesan["jam.{$hari}.selesai.different"] = "Jam tutup hari {$label} tidak boleh sama dengan jam buka.";
        }

        return $pesan;
    }
}
