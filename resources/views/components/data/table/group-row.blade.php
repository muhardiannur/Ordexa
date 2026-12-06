{{-- DS/09 Baris Grup, misalnya "Kopi · 4 menu". Dibuat redup supaya tidak menyaingi nama item di bawahnya. --}}
@props([
    'colspan',
])

<tr {{ $attributes->class('border-b border-border-default bg-bg-background') }}>
    <th scope="colgroup" colspan="{{ $colspan }}" class="h-9 px-4 text-left text-caption text-text-muted">{{ $slot }}</th>
</tr>
