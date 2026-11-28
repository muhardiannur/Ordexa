{{-- DS/09 Foto Menu: 40 (tabel), 64 (keranjang), 80 (menu Customer). Placeholder bila kosong. --}}
@props([
    'size' => 40,
    'src' => null,
    'alt' => '',
])

@php
    $size = in_array((int) $size, [40, 64, 80], true) ? (int) $size : 40;
@endphp

<span {{ $attributes->class([
    'flex shrink-0 items-center justify-center overflow-hidden bg-bg-surface-hover text-icon-muted',
    'size-10 rounded-sm' => $size === 40,
    'size-16 rounded-lg' => $size === 64,
    'size-20 rounded-lg' => $size === 80,
]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" class="size-full object-cover">
    @else
        <x-icon name="utensils" :size="[40 => 16, 64 => 26, 80 => 32][$size]" />
    @endif
</span>
