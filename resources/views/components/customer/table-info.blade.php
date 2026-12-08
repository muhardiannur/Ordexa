{{-- DS/11 Info Meja (keranjang dan checkout). --}}
@props([
    'table',
    'tenant',
])

<div {{ $attributes->class('flex h-12 w-full items-center justify-between gap-3 rounded-lg bg-bg-surface-hover px-4') }}>
    <p class="shrink-0 whitespace-nowrap text-body-sm-strong text-text-primary">{{ $table }}</p>
    <p class="min-w-0 truncate text-caption text-text-secondary">{{ $tenant }}</p>
</div>
