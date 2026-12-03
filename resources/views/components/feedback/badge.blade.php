{{-- DS/07 Badge, satu komponen untuk semua badge status. color dipetakan dari enum status. --}}
@props([
    'color' => 'neutral',
    'dot' => false,
])

@php
    // Warna latar dan titik per jenis badge.
    [$classes, $dotClass] = [
        'neutral' => ['bg-bg-surface-hover text-text-primary', 'bg-text-muted'],
        'neutral-dashed' => ['border border-dashed border-border-strong bg-bg-surface text-text-secondary', 'bg-text-muted'],
        'primary' => ['bg-primary-subtle text-primary-strong', 'bg-primary-default'],
        'info' => ['bg-info-subtle text-info-strong', 'bg-info-main'],
        'success' => ['bg-success-subtle text-success-strong', 'bg-success-main'],
        'warning' => ['bg-warning-subtle text-warning-strong', 'bg-warning-main'],
        'error' => ['bg-error-subtle text-error-strong', 'bg-error-main'],
    ][$color] ?? ['bg-bg-surface-hover text-text-primary', 'bg-text-muted'];
@endphp

<span {{ $attributes->class(['inline-flex h-6 items-center gap-1.5 rounded-full px-3 text-caption whitespace-nowrap', $classes]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotClass }}"></span>
    @endif
    {{ $slot }}
</span>
