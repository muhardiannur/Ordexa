{{--
    DS/11 Status Pesanan Hero (C-07). status: menunggu, meneruskan, berhasil, diterima, atau selesai.
    Deskripsi lewat slot karena QRIS dan tunai hanya beda kalimatnya.
--}}
@props([
    'status',
    'code',
])

@php
    // Judul, ikon, dan warna lingkaran per status. Meneruskan tanpa lingkaran, ikonnya berputar.
    [$judul, $icon, $lingkaran] = [
        'menunggu' => ['Belum Dibayar', 'clock', 'bg-warning-subtle text-icon-warning'],
        'meneruskan' => ['Meneruskan Pesanan', 'loader-circle', 'text-icon-secondary'],
        'berhasil' => ['Pembayaran Berhasil', 'circle-check', 'bg-success-subtle text-icon-success'],
        'diterima' => ['Pesanan Diterima', 'receipt', 'bg-info-subtle text-icon-info'],
        'selesai' => ['Selesai', 'circle-check', 'bg-success-subtle text-icon-success'],
    ][$status];
@endphp

<section {{ $attributes->class('flex w-full flex-col gap-4 rounded-lg border border-border-default bg-bg-surface-hover p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-full {{ $lingkaran }}">
            @if ($status === 'meneruskan')
                <x-icon :name="$icon" :size="32" class="animate-spinner motion-reduce:animate-none" />
            @else
                <x-icon :name="$icon" :size="24" />
            @endif
        </span>
        <span class="inline-flex h-6 items-center rounded-full border border-border-default bg-bg-surface px-3 text-mono-caption text-text-primary">{{ $code }}</span>
    </div>
    {{-- Perubahan status dibacakan pembaca layar. --}}
    <h2 role="status" class="text-h3 text-text-primary">{{ $judul }}</h2>
    <p class="text-body-sm text-text-secondary">{{ $slot }}</p>
</section>
