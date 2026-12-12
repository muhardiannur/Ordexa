{{-- DS/09 Item Notifikasi (T-15). Titik di kiri, latar abu-abu muda bila belum dibaca. --}}
@props([
    'title',
    'description' => null,
    'time' => null,
    'read' => false,
    'href' => null,
])

@php
    $tag = $href === null ? 'div' : 'a';
    // Keterangan dan waktu digabung dalam satu baris, dipisah titik tengah (sesuai Figma).
    $baris = collect([$description, $time])->filter()->implode(' · ');
@endphp

<{{ $tag }}
    @if ($href !== null) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex w-full items-start gap-3 border-b border-border-default px-5 py-3.5 last:border-b-0',
        'bg-bg-hover' => ! $read,
        'hover:bg-bg-surface-hover focus-visible:-outline-offset-3' => $href !== null,
    ]) }}
>
    {{-- Titik: gelap bila belum dibaca, abu-abu muda bila sudah. --}}
    <span class="flex shrink-0 py-1.5">
        <span @class(['size-2 rounded-full', 'bg-primary-default' => ! $read, 'bg-border-default' => $read])></span>
    </span>
    <span class="flex min-w-0 flex-1 flex-col gap-1">
        <span class="text-body-sm-strong text-text-primary">{{ $title }}</span>
        @if ($baris !== '')
            <span class="text-caption text-text-muted">{{ $baris }}</span>
        @endif
    </span>
    @unless ($read)
        {{-- teks sendiri: tidak ada di Figma --}}
        <span class="sr-only">Belum dibaca</span>
    @endunless
</{{ $tag }}>
