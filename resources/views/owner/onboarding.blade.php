{{--
    P-06 Setup Awal.

    Data: sapaan, namaUsaha, jumlahSelesai, persen, langkah (nomor, judul, keterangan, selesai, tombol, url).
--}}
@extends('layouts.dashboard')

@section('title', 'Selamat datang, '.$sapaan)
@section('subtitle', 'Selesaikan lima langkah berikut supaya '.$namaUsaha.' siap menerima pesanan dari meja.')

@section('content')
    @php
        $tuntas = $jumlahSelesai === count($langkah);
        // Langkah pertama yang belum selesai ditonjolkan.
        $nomorBerikut = collect($langkah)->firstWhere('selesai', false)['nomor'] ?? null;
    @endphp

    <div class="flex flex-col gap-section-gap">
        {{-- Progres, atau ajakan membuka Ringkasan bila semua beres. --}}
        <x-owner.setup-progress-card
            :done="$jumlahSelesai"
            :total="count($langkah)"
            :complete="$tuntas"
            :description="$namaUsaha.' siap menerima pesanan dari QR meja.'"
            action-label="Buka Ringkasan"
            :action-href="route('dashboard')"
        />

        {{-- Lima langkah setup. --}}
        <ol class="flex flex-col gap-3">
            @foreach ($langkah as $l)
                <x-owner.setup-step-card
                    :number="$l['nomor']"
                    :title="$l['judul']"
                    :description="$l['keterangan']"
                    :status="$l['selesai'] ? 'selesai' : ($l['nomor'] === $nomorBerikut ? 'berikutnya' : 'belum')"
                    :action-label="$l['tombol']"
                    :action-href="$l['url']"
                />
            @endforeach
        </ol>
    </div>
@endsection
