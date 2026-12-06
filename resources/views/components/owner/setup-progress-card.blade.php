{{--
    DS/12 Kartu Progres Setup (P-06 dan T-01).
    variant panduan: jumlah dan persen di atas bar. variant ringkasan: ajakan satu baris dengan tombol.
    complete: keadaan "Semua langkah selesai" di P-06; description dan tombol dari pemanggil.
--}}
@props([
    'variant' => 'panduan',
    'done' => 0,
    'total' => 5,
    'complete' => false,
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

@php
    $persen = $total > 0 ? (int) round($done / $total * 100) : 0;
    $ringkas = "{$done} dari {$total} langkah selesai";
@endphp

@if ($complete)
    {{-- Semua langkah beres: ajakan membuka Ringkasan. --}}
    <section {{ $attributes->class('flex min-h-18 w-full flex-wrap items-center gap-4 rounded-lg bg-bg-surface-hover px-card-padding py-4') }}>
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-success-main text-icon-on-primary">
            <x-icon name="check" />
        </span>
        <div class="flex min-w-0 grow basis-60 flex-col gap-0.5">
            <h2 class="text-body-sm-strong text-text-primary">Semua langkah selesai</h2>
            @if ($description)
                <p class="text-body-sm text-text-secondary">{{ $description }}</p>
            @endif
        </div>
        @if ($actionLabel && $actionHref)
            <x-action.button :href="$actionHref" class="w-40 max-sm:w-full">{{ $actionLabel }}</x-action.button>
        @endif
    </section>
@elseif ($variant === 'ringkasan')
    {{-- Versi di Ringkasan: ajakan, bar pendek, dan tombol lanjut. --}}
    <section {{ $attributes->class('flex w-full flex-wrap items-center gap-4 rounded-lg border border-border-default bg-bg-surface px-4 py-3') }}>
        <div class="flex min-w-0 grow basis-72 flex-col gap-0.5">
            <h2 class="text-body-sm-strong text-text-primary">Selesaikan pengaturan supaya siap menerima pesanan</h2>
            <p class="text-body-sm text-text-secondary tabular-nums">{{ $ringkas }}</p>
        </div>
        <div class="w-60 max-w-full">
            <x-feedback.progress-bar :value="$persen" label="Progres setup" />
        </div>
        <span class="text-body-sm-strong text-text-primary tabular-nums">{{ $persen }}%</span>
        @if ($actionHref)
            <x-action.button :href="$actionHref">{{ $actionLabel ?? 'Lanjutkan' }}</x-action.button>
        @endif
    </section>
@else
    {{-- Versi di Panduan Awal. --}}
    <section {{ $attributes->class('flex min-h-18 w-full flex-col justify-center gap-3 rounded-lg border border-border-default bg-bg-surface px-card-padding py-3') }}>
        <div class="flex items-center justify-between gap-3 text-body-sm-strong text-text-primary tabular-nums">
            <h2>{{ $ringkas }}</h2>
            <span>{{ $persen }}%</span>
        </div>
        <x-feedback.progress-bar :value="$persen" label="Progres setup" />
    </section>
@endif
