{{-- DS/13 Item Tenant Perhatian (S-01 kartu Daftar tenant): nama tenant, alasan, dan panah ke S-03. --}}
@props([
    'href',
    'name',
    'reason',
])

<a href="{{ $href }}" {{ $attributes->class('flex w-full items-center justify-between gap-3 rounded-lg border border-border-default px-4 py-3 hover:bg-bg-hover') }}>
    <span class="flex min-w-0 flex-col gap-0.5">
        <span class="truncate text-label text-text-primary">{{ $name }}</span>
        <span class="truncate text-caption text-text-muted">{{ $reason }}</span>
    </span>
    <x-icon name="chevron-right" class="shrink-0 text-icon-secondary" />
</a>
