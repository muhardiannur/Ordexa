{{-- C-10 Halaman Error: respons dari alamat menu, bukan tujuan navigasi. Termasuk 404 sisi Customer. --}}
@extends('layouts.customer')

@php
    $penjelasan = null;

    // Jam buka kembali; hari disebut bila bukan hari ini. teks sendiri: tidak ada di Figma (nama hari)
    if ($jenis === 'tutup' && ($bukaLagi ?? null)) {
        $hari = match (true) {
            $bukaLagi->isToday() => '',
            $bukaLagi->isTomorrow() => 'besok ',
            default => 'hari '.array_values(\App\Support\JamOperasional::HARI)[$bukaLagi->dayOfWeekIso - 1].' ',
        };
        $penjelasan = "{$namaUsaha} buka kembali {$hari}pukul ".\App\Support\Format::jam($bukaLagi).'.';
    }
@endphp

@section('title', ['qr' => 'Kode QR tidak dikenali', 'tutup' => 'Sedang tutup', 'tidak-ditemukan' => 'Halaman tidak ditemukan'][$jenis] ?? 'Pemesanan belum tersedia')

@section('content')
    @if ($jenis === 'tidak-ditemukan')
        {{-- Alamat salah atau pesanan milik ponsel lain. teks sendiri: tidak ada di Figma --}}
        <div class="flex w-full flex-1 items-center justify-center px-5 py-20">
            <x-feedback.empty-state
                icon="search"
                title="Halaman tidak ditemukan"
                :description="$urlMenu ? 'Alamatnya mungkin salah, atau pesanan ini dibuat dari ponsel lain.' : 'Pindai ulang kode QR di meja untuk membuka menu.'"
            >
                @if ($urlMenu)
                    <x-slot:action>
                        <x-action.button :href="$urlMenu">Kembali ke Menu</x-action.button>
                    </x-slot:action>
                @endif
            </x-feedback.empty-state>
        </div>
    @else
        <x-customer.error-screen :variant="$jenis" :description="$penjelasan" />
    @endif
@endsection
