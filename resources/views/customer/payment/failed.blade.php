{{-- C-08 Pembayaran Gagal atau Kedaluwarsa, dengan sheet Konfirmasi Batal. --}}
@extends('layouts.customer')

@section('title', 'Pembayaran')

@section('content')
    @php
        $habis = $jenis === 'kedaluwarsa';
    @endphp

    <x-customer.app-bar title="Pembayaran" :back-href="$urlMenu" />

    <div class="flex flex-col gap-6 px-5 py-6">
        <x-shared.payment-result
            :status="$habis ? 'expired' : 'failed'"
            :description="$habis
                ? 'Kode QRIS untuk pesanan ini sudah tidak berlaku. Pesanan belum dikirim ke dapur dan kamu belum ditagih.'
                : 'Pembayaran tidak berhasil diproses. Coba lagi atau bayar di kasir.'"
        />

        {{-- Ringkasan pesanan yang belum dibayar. --}}
        <dl class="flex flex-col gap-3 rounded-lg bg-bg-surface-hover p-5">
            <div class="flex items-center justify-between gap-3">
                <dt class="text-body-sm text-text-secondary">Kode pesanan</dt>
                <dd class="text-mono text-text-primary">{{ $order->kode_pesanan }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3">
                <dt class="text-body-sm text-text-secondary">Total</dt>
                <dd class="text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($order->total_harga) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3">
                <dt class="text-body-sm text-text-secondary">Status bayar</dt>
                <dd class="text-label text-text-primary">{{ $habis ? 'Kedaluwarsa' : 'Gagal' }}</dd>
            </div>
        </dl>

        @if ($errors->has('bayar'))
            <x-feedback.alert color="error" :title="$errors->first('bayar')" />
        @endif
    </div>

    {{-- Coba lagi dengan QR baru, pindah tunai, atau batalkan. --}}
    <div class="mt-auto flex flex-col gap-3 px-5 pt-3 pb-6">
        <form method="POST" action="{{ route('customer.pay.retry', [$tenant->slug, $order->kode_pesanan]) }}">
            @csrf
            <x-action.button submit-loading :size="52" class="w-full">Coba Bayar Lagi</x-action.button>
        </form>
        <form method="POST" action="{{ route('customer.pay.switch', [$tenant->slug, $order->kode_pesanan]) }}">
            @csrf
            <x-action.button submit-loading variant="secondary" :size="52" class="w-full">Bayar di Kasir</x-action.button>
        </form>
        <x-action.button variant="ghost" :size="52" x-data x-on:click="$dispatch('open-modal', 'batal')">Batalkan Pesanan</x-action.button>
    </div>

    <x-overlay.bottom-sheet name="batal" label="Batalkan pesanan ini?">
        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-2">
                <h2 class="text-h4 text-text-primary">Batalkan pesanan ini?</h2>
                <p class="text-body-sm text-text-secondary">Pesanan {{ $order->kode_pesanan }} akan tercatat Dibatalkan di riwayat. Kamu tetap bisa pesan lagi dari menu.</p>
            </div>
            <div class="flex flex-col gap-3">
                <form method="POST" action="{{ route('customer.pay.cancel', [$tenant->slug, $order->kode_pesanan]) }}">
                    @csrf
                    <x-action.button submit-loading :size="52" class="w-full">Ya, Batalkan</x-action.button>
                </form>
                <x-action.button variant="secondary" :size="52" x-on:click="$el.closest('dialog').close()">Kembali</x-action.button>
            </div>
        </div>
    </x-overlay.bottom-sheet>
@endsection
