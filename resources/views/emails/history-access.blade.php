{{--
    Email tautan akses riwayat (C-12, RIW-4). Teks dari frame "Simulasi · Email Tautan Akses".
    Data: businessName, url (tautan bertanda tangan, berlaku 15 menit).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
Halo,

Kamu meminta akses riwayat transaksi di {{ $businessName }}. Ketuk tombol di bawah untuk membukanya.

<x-mail::button :url="$url">
Lihat Riwayat Transaksi
</x-mail::button>

Tautan ini hanya berlaku sementara. Abaikan email ini kalau kamu tidak memintanya.
</x-mail::message>
