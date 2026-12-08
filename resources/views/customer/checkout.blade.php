{{-- C-04 Checkout, email, dan metode pembayaran. --}}
@extends('layouts.customer')

@section('title', 'Checkout')

@section('content')
    @php
        $total = \App\Support\Format::rupiah($ringkasan['total']);
        $metodeAwal = old('metode');
        $emailAwal = old('email', $email);
        $baris = array_map(fn (array $i): array => [
            'quantity' => $i['jumlah'],
            'name' => $i['nama_menu'],
            'detail' => implode(' · ', array_filter([...array_column($i['opsi'], 'nama_opsi'), $i['catatan'] ? 'Catatan: '.$i['catatan'] : null])),
            'total' => $i['subtotal'],
        ], $items);
    @endphp

    <x-customer.app-bar title="Checkout" :back-href="route('customer.cart', $tenant->slug)" />

    {{-- Tombol Bayar aktif hanya bila format email benar dan metode sudah dipilih. --}}
    <form
        method="POST"
        action="{{ route('customer.checkout.store', $tenant->slug) }}"
        x-data="{
            email: @js((string) $emailAwal),
            metode: @js((string) $metodeAwal),
            disentuh: false,
            get emailSah() {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email.trim());
            },
        }"
        class="flex flex-1 flex-col"
    >
        @csrf

        <div class="flex flex-col gap-4 px-5 py-6">
            <x-customer.table-info :table="$namaMeja" :tenant="$tenant->nama_usaha" />
            <x-customer.order-summary :items="$baris" :subtotal="$ringkasan['total']" :total="$ringkasan['total']" />
        </div>

        {{-- Email untuk struk digital. --}}
        <div class="flex flex-col gap-3 border-t-8 border-bg-background px-5 py-6">
            <label for="email" class="text-body-sm-strong text-text-primary">Email untuk struk digital</label>
            <p class="text-caption text-text-muted">Struk dan tautan riwayat transaksi dikirim ke email ini.</p>
            <x-form.input
                name="email"
                type="email"
                platform="customer"
                :value="$emailAwal"
                autocomplete="email"
                inputmode="email"
                x-model="email"
                x-on:blur="disentuh = true"
            />
            @unless ($errors->has('email'))
                <p x-show="disentuh && email !== '' && ! emailSah" x-cloak role="alert" class="text-caption text-error-strong">Tulis email dengan format yang benar, misalnya nama@email.com.</p>
            @endunless
        </div>

        {{-- Metode pembayaran. --}}
        <fieldset class="flex flex-col gap-3 border-t-8 border-bg-background px-5 py-6">
            <legend class="float-left mb-4 w-full text-body-sm-strong text-text-primary">Metode pembayaran</legend>
            <x-customer.payment-method-option value="qris" icon="scan-qr-code" title="QRIS" description="Bayar digital instan via aplikasi e-wallet / m-banking apa saja" :checked="$metodeAwal === 'qris'" x-model="metode" />
            <x-customer.payment-method-option value="tunai" icon="banknote" title="Bayar di Kasir" description="Bayar tunai ke kasir setelah pesanan dibuat" :checked="$metodeAwal === 'tunai'" x-model="metode" />
            @error('metode')
                <p role="alert" class="text-caption text-error-strong">{{ $message }}</p>
            @enderror
        </fieldset>

        <x-customer.bottom-bar>
            <x-action.button submit-loading :size="52" :disabled="! $metodeAwal || ! $emailAwal" disabled-when="! (emailSah && metode)" class="w-full">
                <span x-text="metode === 'tunai' ? 'Pesan & Bayar di Kasir' : @js('Bayar '.$total)">{{ $metodeAwal === 'tunai' ? 'Pesan & Bayar di Kasir' : 'Bayar '.$total }}</span>
            </x-action.button>
        </x-customer.bottom-bar>
    </form>
@endsection
