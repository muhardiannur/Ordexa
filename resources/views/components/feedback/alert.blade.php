{{-- DS/07 Alert: pesan di dalam konten. Deskripsi lewat slot. --}}
@props([
    'color' => 'info',
    'title',
    'icon' => true,
])

@php
    // Warna dan ikon per jenis pesan.
    [$box, $iconName, $iconClass, $titleClass] = [
        'info' => ['border-info-border bg-info-subtle', 'info', 'text-icon-info', 'text-info-strong'],
        'success' => ['border-success-border bg-success-subtle', 'circle-check', 'text-icon-success', 'text-success-strong'],
        'warning' => ['border-warning-border bg-warning-subtle', 'triangle-alert', 'text-icon-warning', 'text-warning-strong'],
        'error' => ['border-error-border bg-error-subtle', 'circle-alert', 'text-icon-error', 'text-error-strong'],
    ][$color] ?? ['border-info-border bg-info-subtle', 'info', 'text-icon-info', 'text-info-strong'];
@endphp

<div role="{{ $color === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['flex w-full items-start gap-3 rounded-md border px-4 py-3', $box]) }}>
    @if ($icon)
        <x-icon :name="$iconName" :class="$iconClass" />
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-0.5">
        <p class="text-body-sm-strong {{ $titleClass }}">{{ $title }}</p>
        @if ($slot->isNotEmpty())
            <div class="text-body-sm text-text-primary">{{ $slot }}</div>
        @endif
    </div>
</div>
