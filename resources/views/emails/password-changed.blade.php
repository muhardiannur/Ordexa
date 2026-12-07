{{--
    Email pemberitahuan ganti kata sandi (T-16 Akun Saya).
    Data: ownerName, changedAt ("7 Des 2026, 10.42"), resetUrl (P-05 Lupa Kata Sandi).
    teks sendiri: tidak ada di Figma (gaya mengikuti email aktivasi dan reset sandi).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
# Kata sandi diganti

Halo {{ $ownerName }},

Kata sandi akun Ordexa kamu diganti pada {{ $changedAt }}. Perangkat lain yang memakai akun ini sudah dikeluarkan.

Kalau kamu tidak merasa menggantinya, segera atur ulang kata sandi lewat tombol di bawah.

<x-mail::button :url="$resetUrl">
Atur Ulang Kata Sandi
</x-mail::button>
</x-mail::message>
