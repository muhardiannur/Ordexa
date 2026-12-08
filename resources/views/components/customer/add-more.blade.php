{{-- DS/11 Tambah Menu Lain: kembali ke menu dari keranjang. --}}
@props(['href'])

<a href="{{ $href }}" {{ $attributes->class('flex h-12 w-full items-center justify-center gap-2 rounded-lg border border-dashed border-border-strong px-4 text-label text-text-secondary transition-colors hover:bg-bg-hover') }}>
    <x-icon name="plus" :size="20" />
    Tambah menu lain
</a>
