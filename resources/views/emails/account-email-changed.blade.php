{{--
    Email pemberitahuan ganti email masuk (T-16 Akun Saya), dikirim ke email LAMA.
    Data: ownerName, oldEmail, newEmail, changedAt ("7 Des 2026, 10.42").
    teks sendiri: tidak ada di Figma (gaya mengikuti email aktivasi dan reset sandi).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Email masuk diganti

Halo {{ $ownerName }},

Email untuk masuk ke dasbor Ordexa diganti dari {{ $oldEmail }} menjadi {{ $newEmail }} pada {{ $changedAt }}. Mulai sekarang, masuk memakai email baru.

Kalau kamu tidak merasa menggantinya, segera hubungi pengelola Ordexa supaya akunmu diamankan.
</x-mail::message>
