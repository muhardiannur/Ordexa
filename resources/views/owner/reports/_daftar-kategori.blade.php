{{-- T-09 daftar kategori: tiap baris memuat nama, pendapatan dan porsi dalam satu baris, lalu bilah porsi selebar kartu. --}}
<div class="flex w-full flex-col gap-4">
    @foreach ($daftar as $k)
        @php($lainnya = $k['nama'] === \App\Services\Report\SalesReport::LAINNYA)
        <div class="flex w-full flex-col gap-2">
            <div class="flex items-baseline justify-between gap-4">
                {{-- teks sendiri: tidak ada di Figma (penjelasan "Lainnya" lewat tooltip) --}}
                <span @class(['min-w-0 truncate text-body-sm', 'text-text-primary' => ! $lainnya, 'text-text-muted' => $lainnya]) @if ($lainnya) title="Tanpa kategori atau menu sudah dihapus" @endif>{{ $k['nama'] }}</span>
                <span class="shrink-0 text-body-sm tabular-nums">
                    <span class="text-label text-text-primary">{{ \App\Support\Format::rupiah($k['pendapatan']) }}</span>
                    <span class="text-text-secondary">· {{ $k['persen'] }}%</span>
                </span>
            </div>
            <x-feedback.progress-bar :value="$k['persen']" :label="'Porsi '.$k['nama']" class="w-full" />
        </div>
    @endforeach
</div>
