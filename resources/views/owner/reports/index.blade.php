{{-- T-09 Laporan Penjualan: periode, empat KPI, grafik pendapatan, menu terlaris, penjualan per kategori, ekspor. --}}
@extends('layouts.dashboard')

@section('title', 'Laporan Penjualan')
@section('subtitle', 'Ringkasan penjualan dari pesanan yang masuk lewat Ordexa.')

@php
    // Keterangan di bawah angka KPI; kosong memakai "-" (Figma).
    $kosong = ! $adaData;
    $metaPendapatan = match (true) {
        $kosong => 'Belum ada transaksi',
        $banding === null => 'Belum ada pembanding', // teks sendiri: tidak ada di Figma
        $banding > 0 => 'Naik '.$banding.'% dari '.$labelLalu,
        $banding < 0 => 'Turun '.abs($banding).'% dari '.$labelLalu,
        default => 'Sama dengan '.$labelLalu, // teks sendiri: tidak ada di Figma
    };
    // Warna keterangan: hijau bila naik, merah bila turun.
    $trenPendapatan = $kosong || $banding === null ? null : ($banding > 0 ? 'naik' : ($banding < 0 ? 'turun' : null));
    $rataItem = $ringkasan['pesanan'] > 0 ? round($ringkasan['item_terjual'] / $ringkasan['pesanan'], 1) : 0;
    $adaGrafik = collect($grafik['items'])->sum('value') > 0;
    // Pemilih mengikuti periode: tanggal untuk Harian, minggu untuk Mingguan, bulan untuk Bulanan.
    $jenisInput = ['harian' => 'date', 'mingguan' => 'week', 'bulanan' => 'month'][$periode];
    $nilaiTanggal = match ($periode) {
        'bulanan' => substr($tanggal, 0, 7),
        'mingguan' => \Illuminate\Support\Carbon::parse($tanggal)->format('o-\WW'),
        default => $tanggal,
    };
    $maksTanggal = match ($periode) {
        'bulanan' => now()->format('Y-m'),
        'mingguan' => now()->format('o-\WW'),
        default => now()->toDateString(),
    };
@endphp

{{-- Tombol Ekspor hanya untuk paket yang punya fitur ekspor; nonaktif saat belum ada data. --}}
@if ($bisaEkspor)
    @section('actions')
        <x-navigation.dropdown id="menu-ekspor" label="Menu ekspor">
            <x-slot:trigger>
                <x-action.button variant="secondary" icon="download" popovertarget="menu-ekspor" aria-haspopup="menu" :disabled="$kosong">Ekspor</x-action.button>
            </x-slot:trigger>
            {{-- Setelah unduhan dimulai, toast konfirmasi tampil (Figma "Laporan ... berhasil diunduh"). --}}
            <x-navigation.dropdown.item :href="route('reports.export', ['periode' => $periode, 'tanggal' => $tanggal, 'format' => 'csv'])" x-on:click="$dispatch('toast', { variant: 'success', message: @js('Laporan '.$label.' berhasil diunduh') })">Unduh CSV</x-navigation.dropdown.item>
            <x-navigation.dropdown.item :href="route('reports.export', ['periode' => $periode, 'tanggal' => $tanggal, 'format' => 'xlsx'])" x-on:click="$dispatch('toast', { variant: 'success', message: @js('Laporan '.$label.' berhasil diunduh') })">Unduh Excel (.xlsx)</x-navigation.dropdown.item>
        </x-navigation.dropdown>
    @endsection
@endif

@section('content')
    {{-- Pilihan periode di kiri, pemilih tanggal di kanan. --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-navigation.segmented label="Pilihan periode">
            @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $kunci => $nama)
                <x-navigation.segmented.item :href="route('reports.index', ['periode' => $kunci, 'tanggal' => $tanggal])" :active="$periode === $kunci">{{ $nama }}</x-navigation.segmented.item>
            @endforeach
        </x-navigation.segmented>

        {{-- TBD: tidak ada komponen pemilih tanggal di Design System, sementara memakai input tanggal/minggu/bulan bawaan browser. --}}
        <form method="GET" action="{{ route('reports.index') }}" x-data x-on:change="$el.requestSubmit()" class="w-52">
            <input type="hidden" name="periode" value="{{ $periode }}">
            <x-form.input name="tanggal" :type="$jenisInput" size="40" :value="$nilaiTanggal" :max="$maksTanggal" :display="$label" aria-label="Pilih tanggal laporan" />
        </form>
    </div>

    {{-- Empat KPI periode terpilih. --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-data.kpi label="Pendapatan" :value="\App\Support\Format::rupiah($ringkasan['pendapatan'])" :meta="$metaPendapatan" :trend="$trenPendapatan" />
        <x-data.kpi label="Jumlah pesanan" :value="\App\Support\Format::angka($ringkasan['pesanan'])" :meta="$kosong ? '-' : 'QRIS ('.\App\Support\Format::angka($ringkasan['qris']).') · tunai ('.\App\Support\Format::angka($ringkasan['tunai']).')'" />
        <x-data.kpi label="Rata-rata per pesanan" :value="\App\Support\Format::rupiah($ringkasan['rata_rata'])" :meta="$kosong ? '-' : 'Dari '.\App\Support\Format::angka($ringkasan['pesanan']).' pesanan'" />
        <x-data.kpi label="Item terjual" :value="\App\Support\Format::angka($ringkasan['item_terjual'])" :meta="$kosong ? '-' : 'Rata-rata '.str_replace('.', ',', (string) $rataItem).' item per pesanan'" />
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Grafik pendapatan: per jam (harian) atau per hari. --}}
        <x-data.card :title="$grafik['judul']" :subtitle="$label" class="lg:col-span-2">
            @if ($adaGrafik)
                <x-data.bar-chart :items="$grafik['items']" :label="$grafik['judul']" :label-every="$grafik['tiap']" />
            @else
                <div class="flex min-h-64 flex-1 items-center justify-center rounded-lg border border-dashed border-border-strong">
                    <p class="text-body-sm text-text-secondary">Belum ada pendapatan pada periode ini</p>
                </div>
            @endif
        </x-data.card>

        {{-- Menu terlaris pada periode, dengan jumlah terjual dan pendapatannya. --}}
        <x-data.card title="Menu terlaris" :subtitle="$hariIni ? 'Hari ini' : $label" :kosong="count($ringkasan['menu_terlaris']) === 0">
            @forelse ($ringkasan['menu_terlaris'] as $m)
                <div class="flex items-center gap-3 border-t border-border-default pt-3">
                    <span class="w-5 text-body-sm-strong text-text-muted tabular-nums">{{ $loop->iteration }}.</span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-label text-text-primary">{{ $m['nama'] }}</span>
                        <span class="text-caption text-text-muted tabular-nums">{{ \App\Support\Format::angka($m['jumlah']) }} terjual</span>
                    </span>
                    <span class="shrink-0 text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($m['pendapatan']) }}</span>
                </div>
            @empty
                <x-feedback.empty-state placement="card" title="Belum ada penjualan" description="Menu terlaris muncul setelah ada pesanan." />
            @endforelse
        </x-data.card>
    </div>

    {{-- Penjualan per kategori: porsi dari total pendapatan periode, 5 teratas; sisanya lewat "Lihat semua". --}}
    @php($semuaKategori = $ringkasan['kategori'])
    <x-data.card title="Penjualan per kategori" subtitle="Porsi dari total pendapatan periode" :link-open="count($semuaKategori) > 5 ? 'semua-kategori' : null" :kosong="count($semuaKategori) === 0">
        @if (count($semuaKategori) > 0)
            @include('owner.reports._daftar-kategori', ['daftar' => array_slice($semuaKategori, 0, 5)])
        @else
            <x-feedback.empty-state placement="card" title="Belum ada data penjualan" description="Penjualan per kategori muncul setelah ada pesanan pada periode ini." />
        @endif
    </x-data.card>

    @if (count($semuaKategori) > 5)
        {{-- Panel daftar lengkap kategori. --}}
        <x-overlay.side-panel name="semua-kategori" title="Semua kategori" variant="detail">
            <p class="mb-4 text-caption text-text-muted">Porsi dari total pendapatan periode</p>
            @include('owner.reports._daftar-kategori', ['daftar' => $semuaKategori])
        </x-overlay.side-panel>
    @endif
@endsection
