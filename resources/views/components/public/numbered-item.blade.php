{{-- DS/14 Item Nomor (section Integrasi POS). Dipakai di dalam <ol>. --}}
@props([
    'number',
])

<li {{ $attributes->class('flex items-center gap-4') }}>
    <span aria-hidden="true" class="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary-subtle text-body-sm-strong text-primary-strong">{{ $number }}</span>
    <span class="min-w-0 text-body text-text-primary">{{ $slot }}</span>
</li>
