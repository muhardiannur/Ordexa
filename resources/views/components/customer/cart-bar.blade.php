{{-- DS/11 Cart Bar (C-01), muncul setelah item pertama masuk dan menempel di bawah layar. --}}
@props([
    'href',
    'count',
    'total',
])

<div {{ $attributes->class('sticky bottom-0 z-10 mt-auto border-t border-border-default bg-bg-surface px-5 pt-4 pb-6') }}>
    <a href="{{ $href }}" class="flex h-14 items-center justify-between gap-3 rounded-lg bg-primary-default px-4 text-body-sm-strong text-text-on-primary transition-colors hover:bg-primary-hover active:bg-primary-pressed">
        <span class="tabular-nums">{{ $count }} item · {{ \App\Support\Format::rupiah($total) }}</span>
        <span class="flex items-center gap-1">
            Lihat Keranjang
            <x-icon name="chevron-right" :size="20" />
        </span>
    </a>
</div>
