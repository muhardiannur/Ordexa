{{-- DS/09 Kartu dasbor: judul + tautan "Lihat semua" opsional, isi lewat slot. --}}
@props([
    'title' => null,
    'linkHref' => null,
    'linkLabel' => 'Lihat semua',
])

<section {{ $attributes->class('flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    {{-- Kepala kartu. --}}
    @if ($title || $linkHref)
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-h4 text-text-primary">{{ $title }}</h2>
            @if ($linkHref)
                <a href="{{ $linkHref }}" class="inline-flex shrink-0 items-center gap-1 rounded-sm text-body-sm-strong text-text-link hover:underline">
                    {{ $linkLabel }}
                    <x-icon name="chevron-right" :size="16" class="text-icon-brand" />
                </a>
            @endif
        </div>
    @endif

    {{ $slot }}
</section>
