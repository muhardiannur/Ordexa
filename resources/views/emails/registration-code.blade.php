{{--
    Email kode verifikasi pendaftaran (P-02, AKN-1).
    Data: ownerName, code (6 angka), expiresInMinutes.
    teks sendiri: tidak ada di Figma.
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Verifikasi email kamu

Halo {{ $ownerName }},

Masukkan kode ini di halaman pendaftaran Ordexa.

<x-mail::panel>
# {{ $code }}
</x-mail::panel>

Kode berlaku {{ $expiresInMinutes }} menit. Abaikan email ini kalau kamu tidak mendaftar.
</x-mail::message>
