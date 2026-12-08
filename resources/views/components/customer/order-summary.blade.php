{{-- DS/11 Ringkasan Pesanan (C-04). items: [['quantity', 'name', 'detail', 'total']]. --}}
@props([
    'items',
    'subtotal',
    'total',
])

<section {{ $attributes->class('flex w-full flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-5') }}>
    <h2 class="text-body-sm-strong text-text-primary">Ringkasan pesanan</h2>

    {{-- Satu baris per item, pilihan dan catatan di bawah namanya. --}}
    @foreach ($items as $item)
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <p class="text-label text-text-primary">{{ $item['quantity'] }}× {{ $item['name'] }}</p>
                @if ($item['detail'] !== '')
                    <p class="text-caption break-words text-text-muted">{{ $item['detail'] }}</p>
                @endif
            </div>
            <p class="text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($item['total']) }}</p>
        </div>
    @endforeach

    <dl class="flex flex-col gap-3 border-t border-border-default pt-4">
        <div class="flex items-start justify-between gap-3">
            <dt class="text-body-sm text-text-secondary">Subtotal</dt>
            <dd class="text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($subtotal) }}</dd>
        </div>
        <div class="flex items-start justify-between gap-3">
            <dt class="text-body-sm-strong text-text-primary">Total</dt>
            <dd class="text-h4 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($total) }}</dd>
        </div>
    </dl>
</section>
