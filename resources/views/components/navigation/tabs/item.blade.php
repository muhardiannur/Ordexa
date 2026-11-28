{{-- DS/08 Tab, dengan count pill opsional. --}}
@props([
    'href',
    'active' => false,
    'count' => null,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'relative z-10 flex h-10 shrink-0 items-center gap-2 border-b-2 px-1 whitespace-nowrap focus-visible:-outline-offset-3',
        'border-primary-default text-body-sm-strong text-text-primary' => $active,
        'border-transparent text-label text-text-secondary hover:text-text-primary' => ! $active,
    ]) }}
>
    {{ $slot }}
    @if ($count !== null)
        <x-feedback.count-pill :count="$count" :active="$active" />
    @endif
</a>
