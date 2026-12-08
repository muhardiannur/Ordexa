{{-- C-05 Pembayaran QRIS. --}}
@extends('layouts.customer')

@section('title', 'Pembayaran QRIS')

@section('content')
    <x-customer.app-bar title="Pembayaran QRIS" :back-href="$urlMenu" />

    {{-- Hitung mundur dari server, status diperiksa berkala. Lunas hanya datang dari webhook. --}}
    <div
        x-data="{
            waktu: @js(\App\Support\Format::hitungMundur($payment['sisa_detik'])),
            init() {
                const tenggat = Date.now() + @js((int) $payment['sisa_detik']) * 1000;
                setInterval(() => {
                    const s = Math.max(0, Math.ceil((tenggat - Date.now()) / 1000));
                    this.waktu = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
                }, 1000);
                this.periksa();
            },
            async periksa() {
                try {
                    const balasan = await fetch(@js($payment['status_url']), { headers: { Accept: 'application/json' } });
                    const data = await balasan.json();
                    if (data.tujuan) return window.location.assign(data.tujuan);
                } catch {}
                setTimeout(() => this.periksa(), 5000);
            },
        }"
        class="flex flex-col gap-6 px-5 py-8"
    >
        @if ($errors->has('bayar'))
            <x-feedback.alert color="error" :title="$errors->first('bayar')" />
        @endif

        <x-shared.qris-panel
            :time="\App\Support\Format::hitungMundur($payment['sisa_detik'])"
            time-binding="waktu"
            :svg="$payment['qr_svg']"
            :recipient="'a.n. '.$tenant->nama_usaha"
            :copy-url="$payment['qr_url']"
            :rows="[
                ['label' => 'Total bayar', 'value' => \App\Support\Format::rupiah($payment['total'])],
                ['label' => 'Kode pesanan', 'value' => $order->kode_pesanan, 'mono' => true],
            ]"
            :steps="['Buka m-banking atau e-wallet', 'Pilih Scan QR, arahkan ke kode di atas', 'Cek total, lalu konfirmasi pembayaran']"
        />
    </div>

    {{-- Unduh gambar QR atau pindah ke bayar di kasir. --}}
    <x-customer.bottom-bar variant="dua">
        <x-action.button :href="$payment['unduh_url']" :size="52" download>Unduh QR</x-action.button>
        <form method="POST" action="{{ route('customer.pay.switch', [$tenant->slug, $order->kode_pesanan]) }}">
            @csrf
            <x-action.button submit-loading variant="secondary" :size="52" class="w-full">Bayar di Kasir</x-action.button>
        </form>
    </x-customer.bottom-bar>
@endsection
