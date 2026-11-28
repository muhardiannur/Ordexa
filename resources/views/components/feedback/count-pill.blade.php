{{-- DS/07 Count Pill: jumlah data di samping label tab. --}}
@props([
    'count',
    'active' => false,
])

<span {{ $attributes->class([
    'inline-flex h-6 min-w-7 items-center justify-center rounded-full px-2 text-caption tabular-nums',
    'bg-primary-subtle text-primary-strong' => $active,
    'bg-bg-surface-hover text-text-secondary' => ! $active,
]) }}>{{ \App\Support\Format::angka($count) }}</span>
