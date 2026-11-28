{{--
    Email tautan reset kata sandi (AKN-5), dikirim dari P-05 ke Owner atau Super Admin.
    Data: url (P-07 beserta token), expiresInMinutes (config auth.passwords.users.expire; TBD: KT-18).
    Mailable (backend): ->subject('Atur ulang kata sandi Ordexa')->markdown('emails.password-reset').
    teks sendiri: tidak ada di Figma (gaya mengikuti frame "Simulasi · Email Tautan Akses").
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Atur kata sandi baru

Halo,

Kamu meminta tautan untuk membuat kata sandi baru di Ordexa. Ketuk tombol di bawah untuk melanjutkan.

<x-mail::button :url="$url">
Atur Kata Sandi Baru
</x-mail::button>

Tautan ini berlaku {{ $expiresInMinutes }} menit. Abaikan email ini kalau kamu tidak memintanya; kata sandimu tidak berubah.
</x-mail::message>
