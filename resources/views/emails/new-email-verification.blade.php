{{--
    Email konfirmasi email masuk baru (T-16 Akun Saya), dikirim ke email BARU.
    Data: ownerName, newEmail, url (tautan bertanda tangan), expiresInMinutes.
    teks sendiri: tidak ada di Figma (gaya mengikuti email reset sandi).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Konfirmasi email baru

Halo {{ $ownerName }},

Kamu meminta email untuk masuk ke dasbor Ordexa diganti menjadi {{ $newEmail }}. Tekan tombol di bawah untuk mengonfirmasi. Kalau belum masuk, kamu diminta masuk dulu memakai email lama.

<x-mail::button :url="$url">
Konfirmasi Email
</x-mail::button>

Tautan ini berlaku {{ $expiresInMinutes }} menit. Abaikan email ini kalau kamu tidak memintanya; email masukmu tidak berubah.
</x-mail::message>
