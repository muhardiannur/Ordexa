{{-- DS/07 Progress Bar (progres setup, pemakaian paket). value dalam persen. --}}
@props([
    'value' => 0,
    'label',
])

@php
    $percent = (int) round(max(0, min(100, (float) $value)));
@endphp

<div
    role="progressbar"
    aria-label="{{ $label }}"
    aria-valuemin="0"
    aria-valuemax="100"
    aria-valuenow="{{ $percent }}"
    {{ $attributes->class('h-2 w-full overflow-hidden rounded-full bg-bg-surface-hover') }}
>
    {{-- Lebar isi lewat atribut SVG, tanpa atribut style. --}}
    <svg class="block size-full" aria-hidden="true">
        @if ($percent > 0)
            <rect width="{{ $percent }}%" height="100%" rx="4" class="fill-primary-default" />
        @endif
    </svg>
</div>
