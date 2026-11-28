{{-- DS/09 KPI. value sudah diformat pemanggil lewat App\Support\Format. --}}
@props([
    'label',
    'value',
    'meta' => null,
])

<div {{ $attributes->class('flex min-h-28 flex-col gap-1 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    <p class="text-body-sm text-text-secondary">{{ $label }}</p>
    <p class="text-kpi text-text-primary tabular-nums">{{ $value }}</p>
    @if ($meta)
        <p class="text-caption text-text-muted">{{ $meta }}</p>
    @endif
</div>
