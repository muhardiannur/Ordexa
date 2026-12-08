{{-- C-12 Akses Riwayat lewat Email: isi email, tautan terkirim, atau tautan kedaluwarsa. --}}
@extends('layouts.customer')

@section('title', 'Riwayat Transaksi')

@section('content')
    <x-customer.app-bar title="Riwayat Transaksi" :back-href="$urlMenu" />

    @if ($state === 'terkirim')
        <div class="flex flex-1 flex-col items-center justify-center">
            <x-feedback.empty-state
                icon="mail"
                title="Cek email kamu"
                :description="'Tautan akses sudah dikirim ke '.$email.'. Buka tautan itu untuk melihat riwayat di '.$tenant->nama_usaha.'.'"
                class="break-words"
            />
        </div>

        {{-- Boleh kirim lagi setelah hitung mundur habis. --}}
        <div
            x-data="{
                sisa: @js($jeda),

                init() {
                    const habis = Date.now() + this.sisa * 1000;
                    const pengatur = setInterval(() => {
                        this.sisa = Math.max(0, Math.round((habis - Date.now()) / 1000));
                        if (this.sisa === 0) clearInterval(pengatur);
                    }, 500);
                },
            }"
            class="flex flex-col gap-3 px-5 pb-6"
        >
            <x-action.button href="https://mail.google.com/mail/u/0/#inbox" target="_blank" rel="noopener" size="52">Buka Gmail</x-action.button>
            <form method="POST" action="{{ route('customer.history.send', $tenant->slug) }}" class="flex flex-col">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                <x-action.button type="submit" variant="secondary" size="52" :disabled="$jeda > 0" disabled-when="sisa > 0">
                    <span x-show="sisa > 0" class="tabular-nums">Kirim ulang dalam 00:<span x-text="String(sisa).padStart(2, '0')">{{ str_pad((string) $jeda, 2, '0', STR_PAD_LEFT) }}</span></span>
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <span x-show="sisa === 0" x-cloak>Kirim ulang tautan</span>
                </x-action.button>
            </form>
        </div>
    @else
        <div class="flex flex-col gap-6 px-5 py-8">
            {{-- teks sendiri: tidak ada di Figma (tautan kedaluwarsa) --}}
            @if ($state === 'kedaluwarsa')
                <x-feedback.alert color="error" title="Tautan sudah tidak berlaku">Minta tautan baru dengan email yang sama.</x-feedback.alert>
            @endif

            <div class="flex flex-col gap-2">
                <h2 class="text-h3 text-text-primary">Buka riwayat pesananmu</h2>
                <p class="text-body-sm text-text-secondary">Masukkan email yang kamu pakai saat checkout di {{ $tenant->nama_usaha }}. Kami kirim tautan akses sementara ke email itu.</p>
            </div>

            <form method="POST" action="{{ route('customer.history.send', $tenant->slug) }}" class="flex flex-col gap-4">
                @csrf
                <x-form.input name="email" label="Email" type="email" :value="$email" platform="customer" helper="Tautan hanya berlaku sementara." autocomplete="email" required />
                <x-action.button submit-loading size="52">{{ $state === 'kedaluwarsa' ? 'Kirim Tautan Baru' : 'Kirim Tautan Akses' }}</x-action.button>
            </form>
        </div>
    @endif
@endsection
