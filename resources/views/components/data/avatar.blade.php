{{-- DS/09 Avatar. variant initial (akun) atau logo (usaha tenant; src opsional). --}}
@props([
    'variant' => 'initial',
    'size' => 40,
    'name' => '',
    'src' => null,
])

@php
    $size = in_array((int) $size, [32, 40, 48], true) ? (int) $size : 40;
    $sizeClass = [32 => 'size-8', 40 => 'size-10', 48 => 'size-12'][$size];

    // Inisial dari dua kata pertama nama.
    $initials = collect(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

{{-- Logo usaha atau lingkaran inisial. --}}
@if ($variant === 'logo')
    <span {{ $attributes->class(['flex shrink-0 items-center justify-center overflow-hidden rounded-sm bg-bg-surface-hover text-icon-muted', $sizeClass]) }}>
        @if ($src)
            <img src="{{ $src }}" alt="Logo {{ $name }}" class="size-full object-cover">
        @else
            <x-icon name="store" :size="[32 => 16, 40 => 20, 48 => 24][$size]" />
        @endif
    </span>
@else
    <span aria-hidden="true" {{ $attributes->class([
        'flex shrink-0 items-center justify-center rounded-full bg-primary-subtle text-primary-strong',
        $sizeClass,
        'text-caption-strong' => $size === 32,
        'text-body-sm-strong' => $size !== 32,
    ]) }}>{{ $initials }}</span>
@endif
