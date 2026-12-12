{{-- DS/14 Item Nomor (section Integrasi POS dan blok Fitur kedua), lingkaran netral. Dipakai di dalam <ol>. --}}
@props([
    'number',
])

<li {{ $attributes->class('flex items-center gap-4') }}>
    <span aria-hidden="true" class="flex size-7 shrink-0 items-center justify-center rounded-full border border-border-default bg-bg-surface-hover text-body-sm-strong text-text-primary">{{ $number }}</span>
    <span class="min-w-0 text-body text-text-primary">{{ $slot }}</span>
</li>
