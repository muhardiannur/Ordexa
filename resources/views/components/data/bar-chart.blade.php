{{--
    DS/09 Bar Chart. items: [['label' => 'Sen', 'value' => 880000, 'current' => false], ...]
    unit: satuan di belakang angka pada tooltip format number (misalnya "pesanan").
    format: rupiah atau number. Batang "current" (hari ini) memakai warna primary.
    Tiap item boleh punya 'detail' untuk tooltip saat kursor di atas batang.
    Tinggi grafik menyesuaikan kartu induk (minimal setinggi desain Figma).
    label-every: label sumbu bawah hanya di setiap n batang (laporan bulanan: 7).
    Lebih dari 10 batang: kolom melebar mengisi ruang dan batang dipersempit (T-09 harian dan bulanan).
--}}
@props([
    'items',
    'label',
    'format' => 'rupiah',
    'labelEvery' => 1,
    'unit' => null,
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

    // Label angka di sumbu kiri; rupiah tanpa awalan "Rp" (Figma: "1,5 jt", "200 rb").
    $ticks = collect([4, 3, 2, 1, 0])->map(fn (int $i) => $format === 'rupiah'
        ? ltrim(\App\Support\Format::rupiahRingkas($step * $i), 'Rp')
        : \App\Support\Format::angka($step * $i));

    // Banyak batang: kolom fleksibel dan batang lebih sempit.
    $dense = $items->count() > 10;
    $barWidth = $items->count() > 16 ? 'w-3' : 'w-5';

    $full = fn ($value) => $format === 'rupiah'
        ? \App\Support\Format::rupiah($value)
        : \App\Support\Format::angka($value).($unit ? ' '.$unit : '');
@endphp

<figure {{ $attributes->class('flex min-h-34 w-full flex-1 flex-col') }}>
    {{-- Versi teks grafik untuk pembaca layar. --}}
    <figcaption class="sr-only">
        {{ $label }}:
        @foreach ($items as $item)
            {{ $item['label'] }} {{ $full($item['value']) }}{{ $loop->last ? '.' : ';' }}
        @endforeach
    </figcaption>

    {{-- Baris atas: sumbu nilai dan area batang; tingginya mengisi sisa ruang kartu. --}}
    <div class="flex min-h-34 flex-1 gap-2" aria-hidden="true">
        {{-- Sumbu nilai. --}}
        <div class="flex w-13 shrink-0 flex-col justify-between text-caption text-text-muted tabular-nums">
            @foreach ($ticks as $tick)
                <span class="whitespace-nowrap">{{ $tick }}</span>
            @endforeach
        </div>

        {{-- Garis bantu dan batang. --}}
        <div class="relative my-2 min-w-0 flex-1">
            <div class="absolute inset-0 flex flex-col justify-between">
                @foreach ($ticks as $tick)
                    <span class="h-px bg-chart-grid"></span>
                @endforeach
            </div>
            <div class="absolute inset-0 flex justify-between">
                @foreach ($items as $item)
                    @php($height = round(max(0, (float) $item['value']) / $max * 100, 2))
                    <div @class(['group relative flex h-full justify-center', 'w-12' => ! $dense, 'min-w-0 flex-1' => $dense])>
                        {{-- Tinggi batang lewat atribut SVG; svg dalam memotong sudut bawah. --}}
                        <svg @class(['h-full overflow-visible', 'w-7' => ! $dense, $barWidth => $dense])>
                            {{-- Tooltip rincian tepat di atas batang: jangkar nol-ukuran di puncak batang, muncul saat kursor di atas kolom. --}}
                            <foreignObject x="50%" y="{{ 100 - $height }}%" width="1" height="1" overflow="visible">
                                <div class="relative">
                                    <div class="pointer-events-none absolute bottom-0 left-0 z-10 mb-3 hidden w-max -translate-x-1/2 flex-col rounded-md bg-bg-inverse px-3 py-2 text-caption text-text-inverse shadow-md group-hover:flex">
                                        <span>{{ $item['detail'] ?? $item['label'] }}</span>
                                        <span class="text-label tabular-nums">{{ $full($item['value']) }}</span>
                                    </div>
                                </div>
                            </foreignObject>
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
    </div>

    {{-- Label di bawah tiap batang; ml-15 = lebar sumbu nilai + jarak. --}}
    <div class="ml-15 flex justify-between text-caption" aria-hidden="true">
        @foreach ($items as $item)
            <span @class([
                'flex justify-center whitespace-nowrap',
                'w-12 truncate' => ! $dense,
                'min-w-0 flex-1' => $dense,
                'text-text-primary' => $item['current'] ?? false,
                'text-text-muted' => ! ($item['current'] ?? false),
            ])>{{ $loop->index % $labelEvery === 0 ? $item['label'] : '' }}</span>
        @endforeach
    </div>
</figure>
