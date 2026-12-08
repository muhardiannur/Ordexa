{{--
    Email struk digital (PAY-6), isinya sama dengan lampiran PDF dan C-09.
    Data: struk (App\Support\StrukPesanan::data), url (C-09).
    teks sendiri: tidak ada di Figma.
    Isi sengaja tanpa indentasi: baris menjorok dibaca Markdown sebagai blok kode.
--}}
@php
    // Nama menu dan catatan diketik orang: kurung siku dimatikan supaya tidak berubah jadi tautan.
    $aman = fn (?string $teks): string => str_replace(['[', ']'], ['&#91;', '&#93;'], e($teks));
@endphp
<x-mail::message>
# Struk pesanan {{ $struk['kode_pesanan'] }}

Terima kasih sudah memesan di {!! $aman($struk['nama_usaha']) !!}. Struk PDF terlampir di email ini.

Meja: {{ $struk['meja'] }}<br>
Waktu: {{ \App\Support\Format::tanggal($struk['waktu']) }}, {{ \App\Support\Format::jam($struk['waktu']) }}<br>
Metode: {{ $struk['metode'] }}<br>
Status bayar: {{ $struk['status_bayar'] }}

@foreach ($struk['items'] as $item)
@php
    // Pilihan dan catatan disusun dulu supaya tiap item tetap satu paragraf sendiri.
    $rincian = ($item['opsi'] ? '<br>'.$aman($item['opsi']) : '').($item['catatan'] ? '<br>Catatan: '.$aman($item['catatan']) : '');
@endphp
**{{ $item['jumlah'] }}× {!! $aman($item['nama_menu']) !!}** {{ \App\Support\Format::rupiah($item['subtotal']) }}{!! $rincian !!}

@endforeach

**Total {{ \App\Support\Format::rupiah($struk['total']) }}**
@if ($struk['catatan'])

Catatan pesanan: {!! $aman($struk['catatan']) !!}
@endif

<x-mail::button :url="$url">
Lihat Struk
</x-mail::button>
</x-mail::message>
