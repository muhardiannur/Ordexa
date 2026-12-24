{{-- C-11 Riwayat Transaksi, dengan bottom sheet filter. --}}
@extends('layouts.customer')

@section('title', 'Riwayat Transaksi')

@php
    $disaring = $filter['status'] || $filter['periode'] || $filter['dari'] || $filter['sampai'];

    // Dikelompokkan seperti di Figma: hari ini, lalu sebelumnya.
    $kelompok = $transaksi->groupBy(fn (array $t): string => $t['waktu']->isToday() ? 'Hari ini' : 'Sebelumnya');
@endphp

@section('content')
    <x-customer.app-bar title="Riwayat Transaksi" :back-href="$urlKembali" />

    <div x-data class="flex flex-1 flex-col gap-6 px-5 py-6">
        <div class="flex flex-col items-start gap-3">
            <p class="text-caption break-all text-text-muted">{{ $tenant->nama_usaha }}{{ $email ? ' · '.$email : '' }}</p>

            {{-- Tanpa email terbukti hanya pesanan perangkat ini yang tampil. teks sendiri: tidak ada di Figma --}}
            @unless ($email)
                <x-action.link :href="$urlAkses">Lihat semua riwayat lewat email</x-action.link>
            @endunless

            <x-form.chip :selected="(bool) $disaring" aria-haspopup="dialog" x-on:click="$dispatch('open-modal', 'filter-riwayat')">
                <span class="flex items-center gap-2">
                    <x-icon name="filter" :size="16" />
                    Filter
                </span>
            </x-form.chip>
        </div>

        {{-- Terbaru di atas. --}}
        @forelse ($kelompok as $judul => $daftar)
            <section class="flex flex-col gap-3">
                <h2 class="text-caption-strong text-text-muted">{{ $judul }}</h2>
                @foreach ($daftar as $t)
                    <x-customer.history-item
                        :href="$t['url']"
                        :code="$t['kode_pesanan']"
                        :detail="\App\Support\Format::tanggal($t['waktu']).' · '.\App\Support\Format::jam($t['waktu']).' · '.$t['metode']"
                        :total="$t['total']"
                        :status="$t['status']"
                    />
                @endforeach
            </section>
        @empty
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-feedback.empty-state
                icon="receipt"
                :title="$disaring ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi'"
                :description="$disaring ? 'Ubah atau reset filter untuk melihat transaksi lain.' : 'Pesanan yang sudah dibayar atau dibatalkan muncul di sini.'"
            />
        @endforelse
    </div>

    {{-- Filter: rentang cepat atau tanggal sendiri, dan status. --}}
    <x-overlay.bottom-sheet name="filter-riwayat" label="Filter riwayat">
        <form
            id="form-filter"
            method="GET"
            x-data="{
                periode: @js((string) $filter['periode']),
                status: @js((string) $filter['status']),
                dari: @js($filter['periode'] ? '' : (string) $filter['dari']?->format('Y-m-d')),
                sampai: @js($filter['periode'] ? '' : (string) $filter['sampai']?->format('Y-m-d')),

                // Rentang cepat dan tanggal sendiri saling menggantikan.
                pilih(nilai) {
                    this.periode = nilai;
                    this.dari = '';
                    this.sampai = '';
                },
            }"
            class="flex flex-col gap-4"
        >
            {{-- Judul diberi jarak lebih lega daripada antar isian, sama dengan jarak ke tombol. --}}
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-h4 text-text-primary">Filter riwayat</h2>
                <x-action.link :href="$urlReset">Reset</x-action.link>
            </div>

            <fieldset class="flex flex-col gap-4">
                <legend class="mb-2 text-body-sm-strong text-text-primary">Rentang tanggal</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['' => 'Semua', 'hari_ini' => 'Hari ini', '7' => '7 hari', '30' => '30 hari'] as $nilai => $label)
                        <x-form.chip :selected-when="$nilai === '' ? 'periode === \'\' && ! dari && ! sampai' : 'periode === \''.$nilai.'\''" x-on:click="pilih('{{ $nilai }}')">{{ $label }}</x-form.chip>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <x-form.input name="dari" label="Dari" type="date" platform="customer" x-model="dari" x-on:input="periode = ''" />
                    <x-form.input name="sampai" label="Sampai" type="date" platform="customer" x-model="sampai" x-on:input="periode = ''" />
                </div>
            </fieldset>

            <fieldset class="flex flex-col">
                <legend class="mb-2 text-body-sm-strong text-text-primary">Status</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['' => 'Semua', 'lunas' => 'Lunas', 'dibatalkan' => 'Dibatalkan'] as $nilai => $label)
                        <x-form.chip :selected-when="'status === \''.$nilai.'\''" x-on:click="status = '{{ $nilai }}'">{{ $label }}</x-form.chip>
                    @endforeach
                </div>
            </fieldset>

            {{-- Filter tidak boleh menghilangkan halaman asal. --}}
            @if ($asal)
                <input type="hidden" name="asal" value="{{ $asal }}">
            @endif

            <input type="hidden" name="periode" x-bind:value="periode">
            <input type="hidden" name="status" x-bind:value="status">
        </form>

        {{-- Ditambah jarak atas supaya jarak ke tombol sama dengan jarak di bawah judul. --}}
        <x-slot:footer class="mt-4">
            <x-action.button type="submit" form="form-filter" size="52">Terapkan Filter</x-action.button>
        </x-slot:footer>
    </x-overlay.bottom-sheet>
@endsection
