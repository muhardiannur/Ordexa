{{--
    DS/11 Bottom Bar (96), menempel di bawah layar.
    variant: keranjang (total di kiri, tombol di slot), satu (satu tombol), atau dua (dua tombol sama lebar).
    Pada satu dan dua, isi slot diberi lebar penuh oleh pemanggil (class="w-full").
--}}
@props([
    'variant' => 'satu',
    'count' => 0,
    'total' => 0,
])

<div {{ $attributes->class(['sticky bottom-0 z-10 mt-auto flex h-bottom-bar-height shrink-0 items-center gap-3 border-t border-border-default bg-bg-surface px-5', '*:flex-1' => $variant !== 'keranjang', 'justify-between' => $variant === 'keranjang']) }}>
    @if ($variant === 'keranjang')
        <div class="flex flex-col gap-0.5">
            <p class="text-caption text-text-secondary">Total · {{ $count }} item</p>
            <p class="text-h4 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($total) }}</p>
        </div>
    @endif
    {{ $slot }}
</div>
