{{--
    P-05 Lupa Kata Sandi. State "tautan terkirim" bila session('reset_email') ada, hanya untuk
    email terdaftar. Galat: "reset_gagal" (email tidak ditemukan), "reset_ditunda" (diminta
    lagi sebelum 1 menit), "email" (isian).
--}}
@extends('layouts.auth', ['authVariant' => 'centered'])

@section('title', 'Lupa Kata Sandi')

@section('content')
    {{-- Tampilan sesudah tautan terkirim. --}}
    @if (session('reset_email'))
        <x-public.auth-card
            icon="mail"
            title="Cek email kamu"
            :description="'Tautan reset sudah dikirim ke '.session('reset_email').'. Tautan hanya berlaku sementara.'"
        >
            <x-slot:footer>
                <x-action.link :href="url('/masuk')">Kembali ke Masuk</x-action.link>
            </x-slot:footer>
        </x-public.auth-card>
    @else
        {{-- Tampilan awal: form isi email. --}}
        <x-public.auth-card title="Lupa kata sandi?" description="Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru.">
            {{-- teks sendiri: tidak ada di Figma --}}
            @if ($errors->has('reset_gagal'))
                <x-feedback.alert color="error" title="Email tidak ditemukan">{{ $errors->first('reset_gagal') }}</x-feedback.alert>
            @elseif ($errors->has('reset_ditunda'))
                <x-feedback.alert color="warning" title="Tautan sudah dikirim">{{ $errors->first('reset_ditunda') }}</x-feedback.alert>
            @endif

            {{-- Kirim email untuk meminta tautan reset. --}}
            <form method="POST" action="{{ url('/lupa-sandi') }}" class="flex flex-col gap-4" novalidate>
                @csrf
                <x-form.input name="email" type="email" label="Email" placeholder="nama@email.com" autocomplete="email" required />
                <x-action.button :size="44" class="w-full" submit-loading>Kirim Tautan Reset</x-action.button>
            </form>

            <x-slot:footer>
                <x-action.link :href="url('/masuk')">Kembali ke Masuk</x-action.link>
            </x-slot:footer>
        </x-public.auth-card>
    @endif
@endsection
