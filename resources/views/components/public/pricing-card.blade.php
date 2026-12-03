{{--
    DS/14 Kartu Harga (P-01). popular: garis primary 2px + label.
    features: [['label' => '50 menu', 'tersedia' => true], ...]; yang tidak tersedia redup.
--}}
@props([
    'name',
    'price',
    'description' => null,
    'features' => [],
    'popular' => false,
    'popularLabel' => 'Rekomendasi',
    'ctaHref',
])

<article {{ $attributes->class([
    'flex w-full flex-col gap-4 rounded-xl bg-bg-surface p-8',
    'border-2 border-primary-default' => $popular,
    'border border-border-default' => ! $popular,
]) }}>
    {{-- Nama paket dan label rekomendasi. --}}
    <div class="flex min-h-6 flex-wrap items-center justify-between gap-2">
        <h3 class="text-h4 text-text-primary">{{ $name }}</h3>
        @if ($popular)
            <x-feedback.badge color="primary">{{ $popularLabel }}</x-feedback.badge>
        @endif
    </div>

    {{-- Harga per bulan. --}}
    <p class="flex flex-wrap items-center gap-2">
        <span class="text-h1 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($price) }}</span>
        <span class="text-body text-text-secondary">/ bulan</span>
    </p>

    @if ($description)
        <p class="min-h-10 text-body-sm text-text-secondary">{{ $description }}</p>
    @endif

    <div class="h-px bg-border-default"></div>

    {{-- Daftar fitur; yang tidak termasuk dibuat redup. --}}
    <ul class="flex flex-1 flex-col gap-3">
        @foreach ($features as $feature)
            <li class="flex items-center gap-2">
                @if ($feature['tersedia'] ?? true)
                    <x-icon name="check" :size="16" class="text-icon-success" />
                    <span class="text-body-sm text-text-primary">{{ $feature['label'] }}</span>
                @else
                    <x-icon name="minus" :size="16" class="text-icon-muted" />
                    {{-- teks sendiri: tidak ada di Figma (hanya untuk pembaca layar) --}}
                    <span class="text-body-sm text-text-muted"><span class="sr-only">Tidak termasuk: </span>{{ $feature['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>

    {{-- Tombol pilih paket. --}}
    <x-action.button :variant="$popular ? 'primary' : 'secondary'" :size="44" :href="$ctaHref" class="w-full">Pilih {{ $name }}</x-action.button>
</article>
