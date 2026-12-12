{{--
    P-03 Registrasi: Paket & Pembayaran (langkah 2 dari 2) + modal QRIS.
    Data:
    - plans: paket aktif [['id_paket', 'nama_paket', 'harga', 'ringkasan']]; id_paket 'coba' = masa coba gratis
    - selected: id_paket terpilih (opsional)
    - payment: null atau ['id_paket', 'nama_paket', 'nama_usaha', 'total', 'referensi',
      'sisa_detik', 'status', 'status_url', 'qr_svg']
    - success: null atau ['nama_usaha', 'email', 'coba']
    Galat: "id_paket", "payment" (gagal membuat pembayaran).
    TBD: KT-20 dan I-16 cara P-03 mengenali akun dari P-02 ditentukan backend.
--}}
@extends('layouts.auth')

@section('title', 'Pilih Paket')

@php
    use App\Support\Format;

    // Nilai bawaan bila controller tidak mengirim data.
    $plans ??= [];
    $payment ??= null;
    $success ??= null;
    $selected = (string) old('id_paket', $selected ?? $payment['id_paket'] ?? (($plans[0]['id_paket'] ?? null) === 'coba' ? 'coba' : ''));

    // Teks ringkasan tiap paket, dipakai Alpine saat pilihan berganti.
    $summaries = collect($plans)->mapWithKeys(fn (array $plan) => [
        (string) $plan['id_paket'] => [
            'baris' => $plan['id_paket'] === 'coba' ? $plan['nama_paket'] : 'Paket '.$plan['nama_paket'].' · 1 bulan',
            'harga' => Format::rupiah($plan['harga']),
            // Masa coba tidak lewat pembayaran. teks sendiri: tidak ada di Figma
            'tombol' => $plan['id_paket'] === 'coba' ? 'Mulai Coba Gratis' : 'Bayar & Aktifkan Akun',
        ],
    ])->all();

    $current = $summaries[$selected] ?? null;
@endphp

@section('content')
    <div class="flex flex-col gap-6">
        {{-- Penanda langkah 2 dari 2. --}}
        <x-public.registration-stepper :current="2" />

        <div class="flex flex-col gap-1">
            <h1 class="text-h2 text-text-primary">Pilih paket langganan</h1>
            <p class="text-body-sm text-text-secondary">Paket bisa diperpanjang atau diganti nanti dari menu Langganan.</p>
        </div>

        @if ($errors->has('payment'))
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-feedback.alert color="error" title="Pembayaran belum bisa dibuat">{{ $errors->first('payment') }}</x-feedback.alert>
        @endif

        {{-- Pilih paket; tampil pesan kosong bila belum ada paket. --}}
        @if (count($plans))
            <form
                method="POST"
                action="{{ url('/daftar/paket') }}"
                x-data="{ pilihan: @js($selected), ringkasan: @js((object) $summaries), sedangKirim: false }"
                x-on:submit="setTimeout(() => sedangKirim = true)"
                x-on:pageshow.window="sedangKirim = false"
                class="flex flex-col gap-6"
            >
                @csrf

                {{-- Daftar paket yang bisa dipilih. --}}
                <fieldset class="flex flex-col gap-3" @if ($errors->has('id_paket')) aria-describedby="paket-galat" @endif>
                    {{-- teks sendiri: tidak ada di Figma (label pembaca layar) --}}
                    <legend class="sr-only">Paket langganan</legend>
                    @foreach ($plans as $plan)
                        <x-shared.plan-option
                            name="id_paket"
                            :value="$plan['id_paket']"
                            :title="$plan['nama_paket']"
                            :description="$plan['ringkasan'] ?? null"
                            :price="$plan['harga']"
                            :checked="$selected === (string) $plan['id_paket']"
                            x-model="pilihan"
                        />
                    @endforeach
                    @error('id_paket')
                        <p id="paket-galat" class="text-caption text-error-strong">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- Ringkasan biaya yang berubah mengikuti pilihan. --}}
                <div class="flex flex-col gap-1 rounded-lg bg-bg-surface-hover p-4" aria-live="polite">
                    <p class="text-body-sm-strong text-text-primary">Ringkasan</p>
                    <div class="flex items-start justify-between gap-3 py-1 text-body-sm text-text-primary">
                        <span x-text="ringkasan[pilihan]?.baris ?? 'Belum ada paket dipilih'">{{ $current['baris'] ?? 'Belum ada paket dipilih' }}</span>
                        <span class="tabular-nums" x-text="ringkasan[pilihan]?.harga ?? '-'">{{ $current['harga'] ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-border-default pt-3 text-body-strong text-text-primary">
                        <span>Total</span>
                        <span class="tabular-nums" x-text="ringkasan[pilihan]?.harga ?? '-'">{{ $current['harga'] ?? '-' }}</span>
                    </div>
                </div>

                {{-- Tombol kembali dan bayar. --}}
                <div class="flex flex-wrap gap-3">
                    <x-action.button variant="secondary" :size="44" :href="url('/daftar')">Kembali</x-action.button>
                    <x-action.button
                        type="submit"
                        :size="44"
                        class="flex-1"
                        :disabled="$current === null"
                        disabled-when="! ringkasan[pilihan]"
                        loading-when="sedangKirim"
                    ><span x-text="ringkasan[pilihan]?.tombol ?? 'Bayar &amp; Aktifkan Akun'">{{ $current['tombol'] ?? 'Bayar & Aktifkan Akun' }}</span></x-action.button>
                </div>
            </form>
        @else
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-feedback.empty-state placement="card" icon="package" title="Paket belum tersedia" description="Belum ada paket yang bisa dipilih. Silakan coba lagi nanti." />
        @endif

        {{-- Di bawah tombol, bukan di kanan atas (diputuskan 27 Nov 2026; jarak 32px dari tombol). --}}
        <x-action.link :href="url('/masuk')" prompt="Sudah punya akun?" class="pt-2 text-center">Masuk</x-action.link>
    </div>

    {{-- Modal QR muncul setelah tombol bayar ditekan. --}}
    @if ($payment && ! $success)
        <x-shared.qris-modal
            name="bayar-langganan"
            :subtitle="'Paket '.$payment['nama_paket'].' · 1 bulan · '.$payment['nama_usaha']"
            :seconds-left="$payment['sisa_detik']"
            :svg="$payment['qr_svg'] ?? null"
            :copy-url="$payment['qr_url'] ?? null"
            :total="$payment['total']"
            :reference="$payment['referensi']"
            :status="$payment['status'] ?? 'menunggu'"
            :status-url="$payment['status_url'] ?? null"
            :retry-action="url('/daftar/paket')"
            show
        >
            <x-slot:retryFields>
                <input type="hidden" name="id_paket" value="{{ $payment['id_paket'] }}">
            </x-slot:retryFields>
        </x-shared.qris-modal>
    @endif

    {{-- Dialog berhasil setelah pembayaran masuk; sengaja tidak bisa ditutup. --}}
    @if ($success)
        <x-overlay.modal name="bayar-berhasil" bare :dismissible="false" show>
            <x-shared.payment-result
                :title="($success['coba'] ?? false) ? 'Masa coba gratis aktif' : 'Pembayaran berhasil'"
                title-id="bayar-berhasil-title"
                :description="'Akun '.$success['nama_usaha'].' sudah aktif. Lanjutkan setup usaha supaya siap menerima pesanan.'"
            >
                <p class="flex w-full items-center gap-3 rounded-lg bg-bg-surface-hover p-4 text-left text-caption text-text-secondary">
                    <x-icon name="mail" :size="16" class="text-icon-secondary" />
                    <span class="min-w-0 break-words">Email aktivasi dikirim ke {{ $success['email'] }}</span>
                </p>
                <x-slot:actions>
                    <x-action.button :size="44" :href="url('/dashboard')" class="w-full">Mulai Setup Usaha</x-action.button>
                </x-slot:actions>
            </x-shared.payment-result>
        </x-overlay.modal>
    @endif
@endsection
