{{--
    P-04 Login (Owner dan Super Admin, satu form).
    Backend: gagal masuk (salah, terlalu banyak percobaan, tenant tidak aktif) dikirim sebagai
    galat berkunci "auth", teksnya dari lang/id/auth.php. Galat per field: "email", "password".
--}}
@extends('layouts.auth', ['authVariant' => 'centered'])

@section('title', 'Masuk')

@section('content')
    <x-public.auth-card title="Masuk ke Ordexa" description="Masuk untuk melanjutkan ke dashboard Ordexa.">
        {{-- Pesan bila gagal masuk. --}}
        @if ($errors->has('auth'))
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-feedback.alert color="error" title="Gagal masuk">{{ $errors->first('auth') }}</x-feedback.alert>
        @endif

        {{-- Form email dan kata sandi. --}}
        <form method="POST" action="{{ url('/masuk') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <x-form.input name="email" type="email" label="Email" placeholder="nama@email.com" autocomplete="email" required />
            <x-form.input
                name="password"
                type="password"
                label="Kata sandi"
                action-label="Lupa kata sandi?"
                :action-href="url('/lupa-sandi')"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                required
            />
            <x-action.button :size="44" class="w-full" submit-loading>Masuk</x-action.button>
        </form>

        {{-- Ajakan daftar bagi yang belum punya akun. --}}
        <x-slot:footer>
            <x-action.link :href="url('/daftar')" prompt="Belum punya akun?">Daftar</x-action.link>
        </x-slot:footer>
    </x-public.auth-card>
@endsection
