{{-- DS/08 Segmented Item. --}}
@props([
    'href',
    'active' => false,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="true" @endif
    {{ $attributes->class([
        'flex h-8 items-center justify-center rounded-sm px-4 whitespace-nowrap transition-colors',
        'bg-bg-surface text-body-sm-strong text-text-primary shadow-sm' => $active,
        'text-label text-text-secondary hover:text-text-primary' => ! $active,
    ]) }}
>{{ $slot }}</a>
