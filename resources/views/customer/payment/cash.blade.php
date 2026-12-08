{{-- C-06 Instruksi Bayar di Kasir. --}}
@extends('layouts.customer')

@section('title', 'Bayar di Kasir')

@section('content')
    <x-customer.app-bar title="Bayar di Kasir" :back-href="$urlMenu" />

    <div class="flex flex-col items-center gap-8 px-5 py-8 text-center">
        {{-- Penanda bayar tunai. --}}
        <span class="flex size-24 items-center justify-center rounded-full bg-primary-subtle text-primary-strong" aria-hidden="true">
            <x-icon name="banknote" :size="40" />
        </span>

        <div class="flex flex-col gap-2">
            <h2 class="text-h3 text-text-primary">Tunjukkan kode ini ke kasir</h2>
            <p class="text-body-sm text-text-secondary">Sebutkan kode pesanan ini ke kasir, lalu bayar tunai sesuai total.</p>
        </div>

        <div class="flex w-full flex-col gap-4">
            <x-customer.cash-instruction :code="$order->kode_pesanan" :table="$order->nomor_meja" :tenant="$tenant->nama_usaha" />

            {{-- Total yang dibayar tunai. --}}
            <p class="flex h-14 items-center justify-between gap-3 rounded-lg bg-bg-surface-hover px-4">
                <span class="text-body-sm text-text-primary">Total dibayar tunai</span>
                <span class="text-body-strong text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($order->total_harga) }}</span>
            </p>
        </div>
    </div>

    <x-customer.bottom-bar>
        <x-action.button :href="route('customer.order.status', [$tenant->slug, $order->kode_pesanan])" :size="52">Lihat Status Pesanan</x-action.button>
    </x-customer.bottom-bar>
@endsection
