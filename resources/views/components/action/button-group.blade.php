{{-- DS/05 Grup Tombol: Batal di kiri, aksi utama di kanan. --}}
@props([
    'platform' => 'dashboard',
])

<div {{ $attributes->class([
    'flex items-center gap-3',
    'justify-end' => $platform !== 'customer',
    '*:flex-1' => $platform === 'customer',
]) }}>
    {{ $slot }}
</div>
