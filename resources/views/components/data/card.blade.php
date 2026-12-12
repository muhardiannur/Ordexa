{{--
    DS/09 Kartu dasbor: judul + tautan "Lihat semua" opsional, isi lewat slot.
    link-open: nama panel yang dibuka lewat tautan (pengganti link-href, tanpa pindah halaman).
    subtitle: keterangan kecil di bawah judul. kosong: isi kartu berupa empty state, dipusatkan terhadap seluruh kartu (termasuk area judul).
--}}
@props([
    'title' => null,
    'linkHref' => null,
    'linkOpen' => null,
    'linkLabel' => 'Lihat semua',
    'subtitle' => null,
    'kosong' => false,
])

<section {{ $attributes->class(['flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-card-padding', 'relative min-h-56' => $kosong]) }}>
    {{-- Kepala kartu. --}}
    @if ($title || $linkHref || $linkOpen)
        <div class="relative z-10 flex items-center justify-between gap-3">
            <h2 class="text-h4 text-text-primary">{{ $title }}</h2>
            @if ($linkHref)
                <a href="{{ $linkHref }}" class="inline-flex shrink-0 items-center gap-1 rounded-sm text-body-sm-strong text-text-secondary hover:text-text-primary hover:underline">
                    {{ $linkLabel }}
                    <x-icon name="chevron-right" :size="16" class="text-icon-secondary" />
                </a>
            @elseif ($linkOpen)
                <button type="button" x-data x-on:click="$dispatch('open-modal', @js($linkOpen))" class="inline-flex shrink-0 items-center gap-1 rounded-sm text-body-sm-strong text-text-secondary hover:text-text-primary hover:underline">
                    {{ $linkLabel }}
                    <x-icon name="chevron-right" :size="16" class="text-icon-secondary" />
                </button>
            @endif
        </div>
    @endif

    {{-- Keterangan kecil di bawah judul. --}}
    @if ($subtitle)
        <p class="relative z-10 -mt-3 text-caption text-text-muted">{{ $subtitle }}</p>
    @endif

    {{-- Kartu kosong: isi menutupi seluruh kartu supaya tepat di tengah. --}}
    @if ($kosong)
        <div class="absolute inset-0 flex items-center justify-center p-card-padding">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</section>
