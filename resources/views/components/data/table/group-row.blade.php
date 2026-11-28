{{-- DS/09 Baris Grup, misalnya "Kopi · 4 menu". --}}
@props([
    'colspan',
])

<tr {{ $attributes->class('border-b border-border-default bg-bg-surface-hover') }}>
    <th scope="colgroup" colspan="{{ $colspan }}" class="h-9 px-4 text-left text-caption-strong text-text-secondary">{{ $slot }}</th>
</tr>
