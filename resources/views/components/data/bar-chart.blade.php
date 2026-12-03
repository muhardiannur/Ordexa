{{--
    DS/09 Bar Chart. items: [['label' => 'Sen', 'value' => 880000, 'current' => false], ...]
    format: rupiah atau number. Batang "current" (hari ini) memakai warna primary.
--}}
@props([
    'items',
    'label',
    'format' => 'rupiah',
])

@php
    // Cari nilai tertinggi untuk menentukan skala.
    $items = collect($items)->values();
    $highest = (float) ($items->max('value') ?? 0);

    // Langkah sumbu "bulat" (1, 2, 2,5, 5 x 10^n) untuk empat selang.
    $raw = max($highest / 4, $format === 'rupiah' ? 25000 : 1);
    $magnitude = 10 ** floor(log10($raw));
    $steps = $format === 'rupiah' ? [1, 2, 2.5, 5, 10] : [1, 2, 5, 10];
    $step = collect($steps)->map(fn ($s) => $s * $magnitude)->first(fn ($s) => $s >= $raw);
    $max = $step * 4;

    // Label angka di sumbu kiri.
    $ticks = collect([4, 3, 2, 1, 0])->map(fn (int $i) => $format === 'rupiah'
        ? \App\Support\Format::rupiahRingkas($step * $i)
        : \App\Support\Format::angka($step * $i));

    $full = fn ($value) => $format === 'rupiah'
        ? \App\Support\Format::rupiah($value)
        : \App\Support\Format::angka($value);
@endphp

<figure {{ $attributes->class('flex w-full gap-2') }}>
    {{-- Versi teks grafik untuk pembaca layar. --}}
    <figcaption class="sr-only">
        {{ $label }}:
        @foreach ($items as $item)
            {{ $item['label'] }} {{ $full($item['value']) }}{{ $loop->last ? '.' : ';' }}
        @endforeach
    </figcaption>

    {{-- Sumbu nilai. --}}
    <div class="flex h-34 w-13 shrink-0 flex-col justify-between text-caption text-text-muted tabular-nums" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span class="whitespace-nowrap">{{ $tick }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1" aria-hidden="true">
        {{-- Garis bantu dan batang. --}}
        <div class="relative my-2 h-30">
            <div class="absolute inset-0 flex flex-col justify-between">
                @foreach ($ticks as $tick)
                    <span class="h-px bg-chart-grid"></span>
                @endforeach
            </div>
            <div class="absolute inset-0 flex justify-between">
                @foreach ($items as $item)
                    @php($height = round(max(0, (float) $item['value']) / $max * 100, 2))
                    <div class="flex h-full w-12 justify-center">
                        {{-- Tinggi batang lewat atribut SVG; svg dalam memotong sudut bawah. --}}
                        <svg class="h-full w-7">
                            <title>{{ $item['label'] }}: {{ $full($item['value']) }}</title>
                            @if ($height > 0)
                                <svg y="{{ 100 - $height }}%" width="100%" height="{{ $height }}%">
                                    <rect width="100%" height="200%" rx="4" class="{{ ($item['current'] ?? false) ? 'fill-chart-current' : 'fill-chart-inactive' }}" />
                                </svg>
                            @endif
                        </svg>
                    </div>
                @endforeach
            </div>
        </div>
        {{-- Label di bawah tiap batang. --}}
        <div class="flex justify-between text-caption">
            @foreach ($items as $item)
                <span class="w-12 truncate text-center {{ ($item['current'] ?? false) ? 'text-text-primary' : 'text-text-muted' }}">{{ $item['label'] }}</span>
            @endforeach
        </div>
    </div>
</figure>
