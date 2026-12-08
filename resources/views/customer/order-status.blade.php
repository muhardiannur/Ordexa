{{-- C-07 Status Pesanan. --}}
@extends('layouts.customer')

@section('title', 'Status Pesanan')

@php
    $aktif = $pelacak['langkah_aktif'];
    $total = \App\Support\Format::rupiah($order->total_harga);
    $tunai = $pelacak['metode'] === \App\Enums\PaymentMethod::Tunai;

    // Judul kartu ditentukan langkah aktif; kalimatnya beda antara QRIS dan tunai.
    [$status, $penjelasan] = match ($aktif) {
        null => [null, null],
        0 => ['meneruskan', 'Kami sedang meneruskan pesananmu ke kasir. Tunggu sebentar, lalu bayar di kasir.'],
        1 => ['menunggu', $urlBayar
            ? 'Selesaikan pembayaran QRIS supaya pesananmu diteruskan ke kasir.'
            : "Bayar {$total} di kasir dan sebutkan kode pesanan {$order->kode_pesanan}."],
        2 => ['berhasil', $tunai ? 'Pembayaranmu di kasir sudah tercatat. Tunggu sebentar ya.' : 'Pesananmu sedang diteruskan ke kasir.'],
        default => ['diterima', 'Pesananmu sudah diterima kasir. Tunggu di mejamu ya.'],
    };

    // Jam hanya ada pada langkah yang sudah tercapai.
    $langkah = array_map(fn (array $l): array => [
        'label' => $l['label'],
        'waktu' => $l['waktu'] === null ? null : \App\Support\Format::jam($l['waktu']),
    ], $pelacak['langkah']);
@endphp

@section('content')
    <x-customer.app-bar title="Status Pesanan" :back-href="$urlMenu">
        <x-slot:action>
            <x-action.icon-button icon="history" label="Riwayat Transaksi" variant="ghost" :size="40" :href="$urlRiwayat" />
        </x-slot:action>
    </x-customer.app-bar>

    {{-- Status diperiksa berkala; halaman dimuat ulang hanya bila langkahnya berubah. TBD: KT-44. --}}
    <div
        x-data="{
            pengatur: null,

            init() {
                if (! @js($pelacak['selesai'])) this.tunggu();
            },

            // Hanya membaca server Ordexa; gangguan sesaat dicoba lagi pada putaran berikutnya.
            tunggu() {
                this.pengatur = setTimeout(async () => {
                    try {
                        const balasan = await fetch(@js($statusUrl), { headers: { Accept: 'application/json' } });
                        if (balasan.ok && (await balasan.json()).langkah_aktif !== @js($aktif)) return window.location.reload();
                    } catch {}
                    this.tunggu();
                }, 3000);
            },

            destroy() {
                clearTimeout(this.pengatur);
            },
        }"
        class="flex flex-1 flex-col gap-8 px-5 py-6"
    >
        @if ($aktif === null)
            {{-- Dibatalkan: tanpa kartu status dan pelacak. --}}
            <x-feedback.alert color="error" title="Pesanan Dibatalkan">Pesanan {{ $order->kode_pesanan }} dibatalkan. Kamu bisa memesan lagi dari menu.</x-feedback.alert>
        @else
            <x-customer.order-status-hero :status="$status" :code="$order->kode_pesanan">{{ $penjelasan }}</x-customer.order-status-hero>

            <section class="flex flex-col gap-4">
                <h2 class="text-body-sm-strong text-text-primary">Perjalanan pesanan</h2>
                <x-customer.order-tracker :steps="$langkah" :active="$aktif" />
            </section>

            {{-- Ringkasan dan struk hanya setelah dibayar. --}}
            @if ($pelacak['lunas'])
                <div class="flex flex-col gap-3">
                    <x-customer.status-summary-row :summary="$jumlahItem.' item · '.$total" :href="$urlStruk" />
                    <p class="text-caption break-words text-text-muted">Struk dikirim ke {{ $order->email_customer }}</p>
                </div>
            @endif
        @endif
    </div>

    {{-- Aksi mengikuti state: pesan lagi, kembali bayar, atau kembali ke menu. --}}
    <x-customer.bottom-bar>
        <x-action.button :href="$urlBayar ?? $urlMenu" variant="secondary" size="52" class="w-full">
            {{ $aktif === null ? 'Kembali ke Menu' : ($urlBayar ? 'Kembali ke Pembayaran' : 'Tambah Pesanan') }}
        </x-action.button>
    </x-customer.bottom-bar>
@endsection
