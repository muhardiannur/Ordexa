{{-- DS/09 Item Daftar Kartu: baris daftar ringkas di kartu dasbor (maks 5). --}}
@props([
    'title',
    'description' => null,
    'value' => null,
    'href' => null,
])

@php
    $tag = $href === null ? 'div' : 'a';
@endphp

<{{ $tag }}
    @if ($href !== null) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex w-full items-center justify-between gap-3 border-b border-border-default py-3 last:border-b-0',
        'hover:bg-bg-hover' => $href !== null,
    ]) }}
>
    <span class="flex min-w-0 flex-col gap-0.5">
        <span class="truncate text-label text-text-primary">{{ $title }}</span>
        @if ($description)
            <span class="truncate text-caption text-text-muted">{{ $description }}</span>
        @endif
    </span>
    @if ($value !== null)
        <span class="shrink-0 text-right text-body-sm-strong text-text-primary tabular-nums">{{ $value }}</span>
    @endif
    {{ $slot }}
</{{ $tag }}>
