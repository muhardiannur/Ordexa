{{-- DS/07 Spinner: 16 tombol, 20 baris, 24 area konten, 32 satu halaman. --}}
@props([
    'size' => 20,
    'color' => 'primary',
    'label' => 'Memuat',
])

<span role="status" {{ $attributes->class(['inline-flex', $color === 'neutral' ? 'text-icon-muted' : 'text-icon-brand']) }}>
    <x-icon name="loader-circle" :size="$size" class="animate-spinner" />
    {{-- teks sendiri: tidak ada di Figma --}}
    <span class="sr-only">{{ $label }}</span>
</span>
