{{-- DS/09 Item Notifikasi (T-15). Titik bila belum dibaca. --}}
@props([
    'title',
    'description' => null,
    'time' => null,
    'read' => false,
    'href' => null,
])

@php
    $tag = $href === null ? 'div' : 'a';
@endphp

<{{ $tag }}
    @if ($href !== null) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex w-full items-start gap-3 border-b border-border-default px-4 py-3 last:border-b-0',
        'hover:bg-bg-hover focus-visible:-outline-offset-3' => $href !== null,
    ]) }}
>
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
        <span class="text-body-sm-strong text-text-primary">{{ $title }}</span>
        @if ($description)
            <span class="text-caption text-text-secondary">{{ $description }}</span>
        @endif
        @if ($time)
            <span class="text-caption text-text-muted">{{ $time }}</span>
        @endif
    </span>
    <span class="flex shrink-0 py-1">
        <span @class(['size-2 rounded-full bg-primary-default', 'invisible' => $read])></span>
    </span>
    @unless ($read)
        {{-- teks sendiri: tidak ada di Figma --}}
        <span class="sr-only">Belum dibaca</span>
    @endunless
</{{ $tag }}>
