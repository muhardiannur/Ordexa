{{--
    Email pengingat langganan (AKN-6): akan berakhir, masuk Masa Tenggang, atau masa coba sudah berakhir.
    Data: ownerName, tahap (akan_berakhir | masa_tenggang | coba_berakhir), berakhir, akhirTenggang, url (T-13), masaCoba.
    teks sendiri: tidak ada di Figma (gaya mengikuti email lain).
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
<x-mail::message>
@if ($tahap === 'masa_tenggang')
# Langgananmu masuk Masa Tenggang

Halo {{ $ownerName }},

Langganan Ordexa kamu berakhir pada {{ $berakhir }}. Dasbor masih bisa dipakai sampai {{ $akhirTenggang }}, setelah itu akses dibatasi sampai kamu memperpanjang dan pelanggan tidak bisa memesan.
@elseif ($tahap === 'coba_berakhir')
# Masa cobamu sudah berakhir

Halo {{ $ownerName }},

Masa coba Ordexa kamu berakhir pada {{ $berakhir }}. Pilih paket untuk membuka dasbor lagi dan menerima pesanan pelanggan. Menu, meja, dan pengaturanmu tetap tersimpan.
@else
# {{ $masaCoba ? 'Masa cobamu' : 'Langgananmu' }} akan berakhir

Halo {{ $ownerName }},

{{ $masaCoba ? 'Masa coba' : 'Langganan' }} Ordexa kamu berakhir pada {{ $berakhir }}. {{ $masaCoba ? 'Pilih paket' : 'Perpanjang' }} sebelum tanggal itu supaya pesanan pelanggan tidak terhenti.
@endif

<x-mail::button :url="$url">
{{ $masaCoba ? 'Pilih Paket' : 'Perpanjang Langganan' }}
</x-mail::button>
</x-mail::message>
