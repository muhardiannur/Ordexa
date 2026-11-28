{{-- DS/09 Baris Info: label dan nilai yang hanya dibaca. Nilai lewat prop atau slot. --}}
@props([
    'label',
    'value' => null,
])

<div {{ $attributes->class('flex w-full items-start justify-between gap-3 py-1') }}>
    <span class="shrink-0 text-body-sm text-text-muted">{{ $label }}</span>
    <span class="min-w-0 text-right text-body-sm-strong break-words text-text-primary">{{ $slot->isNotEmpty() ? $slot : $value }}</span>
</div>
