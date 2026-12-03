{{-- DS/05 Tombol Ikon. label wajib: dipakai sebagai aria-label. --}}
@props([
    'icon',
    'label',
    'variant' => 'outline',
    'size' => 32,
    'type' => 'button',
    'href' => null,
    'disabled' => false,
])

@php
    // Warna per varian.
    $variants = [
        'outline' => ['border border-border-strong bg-bg-surface text-icon-primary disabled:text-text-disabled', 'hover:bg-bg-hover'],
        'ghost' => ['text-icon-secondary', 'hover:bg-bg-hover'],
        'danger-outline' => ['border border-border-strong bg-bg-surface text-icon-error disabled:text-text-disabled', 'hover:border-error-border hover:bg-error-subtle'],
    ];

    [$baseColor, $interactive] = $variants[$variant] ?? $variants['outline'];

    $isSmall = (int) $size === 32;

    $classes = [
        'relative inline-flex shrink-0 items-center justify-center rounded-md transition-colors',
        'size-8 pointer-coarse:after:absolute pointer-coarse:after:-inset-1.5' => $isSmall,
        'size-10 pointer-coarse:after:absolute pointer-coarse:after:-inset-0.5' => ! $isSmall,
        $baseColor,
        $interactive => ! ($href !== null && $disabled),
        'disabled:pointer-events-none disabled:opacity-50',
        'pointer-events-none opacity-50' => $href !== null && $disabled,
    ];
@endphp

{{-- Tautan bila ada href, selain itu tombol biasa. --}}
@if ($href !== null)
    <a
        @if (! $disabled) href="{{ $href }}" @else role="link" aria-disabled="true" @endif
        aria-label="{{ $label }}"
        title="{{ $label }}"
        {{ $attributes->class($classes) }}
    >
        <x-icon :name="$icon" :size="$isSmall ? 16 : 20" />
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($disabled)
        aria-label="{{ $label }}"
        title="{{ $label }}"
        {{ $attributes->class($classes) }}
    >
        <x-icon :name="$icon" :size="$isSmall ? 16 : 20" />
    </button>
@endif
