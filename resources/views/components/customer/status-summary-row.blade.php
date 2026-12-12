{{-- DS/11 Baris Ringkasan Status (C-07): jumlah item, total, dan tautan ke struk. Lebar penuh, tautan struk didorong ke tepi kanan. --}}
@props([
    'summary',
    'href',
    'label' => 'Lihat Struk',
])

<a href="{{ $href }}" {{ $attributes->class('flex min-h-14 w-full items-center justify-between gap-3 rounded-lg border border-border-default bg-bg-surface px-4 hover:bg-bg-hover') }}>
    <span class="text-body-sm-strong text-text-primary tabular-nums">{{ $summary }}</span>
    <span class="flex items-center gap-1 text-body-sm-strong text-text-link">
        {{ $label }}
        <x-icon name="chevron-right" :size="16" />
    </span>
</a>
