{{-- DS/09 Sel Header. variant: text, number (rata kanan), checkbox. --}}
@props([
    'variant' => 'text',
])

<th scope="col" {{ $attributes->class([
    'h-10 px-4 text-caption whitespace-nowrap text-text-secondary bg-bg-surface-hover',
    'text-left' => $variant === 'text',
    'text-right' => $variant === 'number',
    'w-12 text-left' => $variant === 'checkbox',
]) }}>{{ $slot }}</th>
