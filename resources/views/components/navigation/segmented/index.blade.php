{{-- DS/08 Segmented: pilihan periode T-09. --}}
@props([
    'label' => 'Pilihan',
])

<nav aria-label="{{ $label }}" {{ $attributes->class('inline-flex h-10 items-center gap-1 rounded-md bg-bg-surface-hover p-1') }}>
    {{ $slot }}
</nav>
