{{--
    DS/08 Pagination. paginator: LengthAwarePaginator; label: jenis data ("pesanan").
    Tersembunyi bila hanya satu halaman. Filter di URL ikut terbawa bila controller
    memakai ->withQueryString().
--}}
@props([
    'paginator',
    'label',
])

@php
    // Posisi halaman sekarang dan terakhir.
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();

    // Halaman pertama, terakhir, dan tetangga halaman aktif; sisanya diringkas elipsis.
    $numbers = collect([1, $last, $current - 1, $current, $current + 1]);
    if ($current <= 3) {
        $numbers = $numbers->merge([2, 3]);
    }
    if ($current >= $last - 2) {
        $numbers = $numbers->merge([$last - 1, $last - 2]);
    }

    // Selipkan elipsis di antara nomor yang berjauhan.
    $items = [];
    $previous = 0;
    foreach ($numbers->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values() as $number) {
        if ($number - $previous === 2) {
            $items[] = $previous + 1;
        } elseif ($number - $previous > 2) {
            $items[] = null;
        }
        $items[] = $number;
        $previous = $number;
    }

    $nav = 'inline-flex h-8 items-center gap-1 rounded-md px-2 text-label text-text-secondary pointer-coarse:h-10';
    $page = 'inline-flex size-8 items-center justify-center rounded-md tabular-nums';
    $format = \App\Support\Format::class;
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Halaman {{ $label }}" {{ $attributes->class('flex min-h-14 w-full flex-wrap items-center justify-between gap-2 border-t border-border-default px-4 py-3') }}>
        {{-- Keterangan jumlah data. --}}
        <p class="text-caption text-text-secondary tabular-nums">
            @if ($paginator->firstItem())
                Menampilkan {{ $format::angka($paginator->firstItem()) }}-{{ $format::angka($paginator->lastItem()) }} dari {{ $format::angka($paginator->total()) }} {{ $label }}
            @else
                Menampilkan 0 dari {{ $format::angka($paginator->total()) }} {{ $label }}
            @endif
        </p>

        {{-- Tombol sebelumnya, nomor, dan berikutnya. --}}
        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="{{ $nav }} opacity-40" aria-disabled="true"><x-icon name="chevron-left" :size="16" />Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $nav }} hover:bg-bg-hover"><x-icon name="chevron-left" :size="16" />Sebelumnya</a>
            @endif

            @foreach ($items as $item)
                @if ($item === null)
                    <span class="{{ $page }} text-label text-text-secondary max-sm:hidden" aria-hidden="true">…</span>
                @elseif ($item === $current)
                    <span class="{{ $page }} bg-primary-default text-body-sm-strong text-text-on-primary" aria-current="page">{{ $item }}</span>
                @else
                    <a href="{{ $paginator->url($item) }}" class="{{ $page }} text-label text-text-secondary hover:bg-bg-hover max-sm:hidden" aria-label="Halaman {{ $item }}">{{ $item }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $nav }} hover:bg-bg-hover">Berikutnya<x-icon name="chevron-right" :size="16" /></a>
            @else
                <span class="{{ $nav }} opacity-40" aria-disabled="true">Berikutnya<x-icon name="chevron-right" :size="16" /></span>
            @endif
        </div>
    </nav>
@endif
