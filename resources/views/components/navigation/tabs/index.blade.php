{{-- DS/08 Grup Tab: tab di atas tabel, dengan garis dasar. --}}
@props([
    'label' => 'Tab',
])

<nav aria-label="{{ $label }}" {{ $attributes->class('relative flex w-full gap-6 overflow-x-auto before:absolute before:inset-x-0 before:bottom-0 before:h-px before:bg-border-default') }}>
    {{ $slot }}
</nav>
