{{-- C-09 Struk Digital (sudah dibayar) dan Detail Transaksi (belum dibayar atau dibatalkan). --}}
@extends('layouts.customer')

@php
    $judul = $struk['lunas'] ? 'Struk Digital' : 'Detail Transaksi';

    // Badge di kartu mengikuti keadaan pesanan.
    [$badge, $warna] = match (true) {
        $struk['lunas'] => ['Lunas', 'success'],
        $order->status_pesanan === \App\Enums\OrderStatus::Dibatalkan => ['Dibatalkan', 'error'],
        default => ['Menunggu Pembayaran', 'warning'],
    };
@endphp

@section('title', $judul)

@section('content')
    <x-customer.app-bar :title="$judul" :back-href="$urlRiwayat" />

    <div class="flex flex-col gap-6 px-5 py-6">
        <x-customer.receipt-card :struk="$struk" :logo="$tenant->logo ? asset('storage/'.$tenant->logo) : null" :badge="$badge" :badge-color="$warna" />

        {{-- Keadaan kiriman email, hanya untuk yang sudah dibayar. --}}
        @if ($struk['lunas'] && $statusStruk === 'gagal')
            <x-feedback.alert color="error" title="Struk belum terkirim ke email">Kami coba kirim ulang otomatis. Struk tetap bisa dilihat di sini.</x-feedback.alert>
        @elseif ($struk['lunas'] && $statusStruk === 'terkirim')
            <p class="flex items-start gap-2 text-caption text-text-secondary">
                <x-icon name="check" :size="16" />
                <span class="min-w-0 break-words">Struk terkirim ke {{ $order->email_customer }}</span>
            </p>
        @endif
    </div>

    {{-- Kirim ulang selalu ke email pesanan. --}}
    @if ($struk['lunas'])
        <x-customer.bottom-bar>
            <form method="POST" action="{{ route('customer.receipt.resend', [$tenant->slug, $order->kode_pesanan]) }}" class="flex">
                @csrf
                <x-action.button submit-loading variant="secondary" size="52" class="w-full">Kirim Ulang Struk ke Email</x-action.button>
            </form>
        </x-customer.bottom-bar>
    @endif
@endsection
