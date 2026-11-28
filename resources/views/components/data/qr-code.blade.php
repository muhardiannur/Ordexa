{{--
    DS/09 Kode QR: qris (250) atau table (96).
    svg WAJIB berasal dari app/Services/QrCode (dirender mentah); jangan pernah
    mengisinya dengan input pengguna. Beri jarak putih di sekeliling lewat pembungkus.
--}}
@props([
    'variant' => 'qris',
    'svg' => null,
    'label' => 'Kode QR',
    'fluid' => false,
])

<div
    role="img"
    aria-label="{{ $label }}"
    {{ $attributes->class([
        'flex shrink-0 items-center justify-center bg-bg-surface text-icon-primary *:size-full',
        'size-62.5' => $variant !== 'table' && ! $fluid,
        // fluid: mengikuti lebar pembungkus, tetap persegi.
        'aspect-square w-full max-w-62.5' => $variant !== 'table' && $fluid,
        'size-24' => $variant === 'table',
    ]) }}
>
    @if ($svg)
        {!! $svg !!}
    @else
        <x-icon name="qr-code" :size="null" class="text-icon-muted" />
    @endif
</div>
