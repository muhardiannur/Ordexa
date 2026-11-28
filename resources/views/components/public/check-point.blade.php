{{-- DS/14 Poin Check (P-01 dan panel auth). size: 16 atau 20. --}}
@props([
    'size' => 16,
])

@php
    $isLarge = (int) $size === 20;
@endphp

<li {{ $attributes->class(['flex items-center', 'gap-3' => $isLarge, 'gap-2' => ! $isLarge]) }}>
    <x-icon name="check" :size="$isLarge ? 20 : 16" class="text-icon-success" />
    <span @class([
        'min-w-0',
        'text-body text-text-primary' => $isLarge,
        'text-body-sm text-text-secondary' => ! $isLarge,
    ])>{{ $slot }}</span>
</li>
