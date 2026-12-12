{{-- DS/14 Poin Ikon (P-01 section Fitur). Poin dengan ikon di lingkaran lembut; dipakai di dalam <ul>. --}}
@props([
    'icon',
])

<li {{ $attributes->class('flex items-center gap-3') }}>
    {{-- Lingkaran netral dengan ikon gelap, supaya tidak bersaing dengan warna primary di gambar fitur. --}}
    <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full border border-border-default bg-bg-surface-hover text-icon-primary">
        <x-icon :name="$icon" :size="16" />
    </span>
    <span class="min-w-0 text-body text-text-primary">{{ $slot }}</span>
</li>
