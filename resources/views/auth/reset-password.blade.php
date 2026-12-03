{{--
    P-07 Atur Kata Sandi Baru. Data: token, email, tokenValid (bawaan true).
    State berhasil bila session('reset_done'). Tautan tidak valid bila tokenValid false.
    Galat: "password" (aturan atau konfirmasi tidak cocok).
--}}
@extends('layouts.auth', ['authVariant' => 'centered'])

@section('title', 'Atur Kata Sandi Baru')

@section('content')
    {{-- Sandi sudah tersimpan: arahkan ke halaman masuk. --}}
    @if (session('reset_done'))
        <x-public.auth-card icon="check" icon-color="success" title="Kata sandi diperbarui" description="Silakan masuk dengan kata sandi baru.">
            <x-action.button :size="44" :href="url('/masuk')" class="w-full">Masuk</x-action.button>
        </x-public.auth-card>
    @elseif (! ($tokenValid ?? true))
        {{-- Tautan salah atau kedaluwarsa: tawarkan minta tautan baru. --}}
        {{-- teks sendiri: tidak ada di Figma (tombol mengikuti login-sandi.md). TBD: KT-18 masa berlaku token. --}}
        <x-public.auth-card icon="circle-alert" icon-color="error" title="Tautan tidak berlaku" description="Tautan sudah dipakai atau masa berlakunya habis. Minta tautan baru untuk melanjutkan.">
            <x-action.button :size="44" :href="url('/lupa-sandi')" class="w-full">Minta Tautan Baru</x-action.button>
        </x-public.auth-card>
    @else
        <x-public.auth-card title="Atur kata sandi baru" :description="'Untuk akun '.$email">
            {{-- gap-5: memberi tempat untuk helper kata sandi yang melayang. --}}
            <form method="POST" action="{{ url('/reset-sandi') }}" class="flex flex-col gap-5" novalidate>
                @csrf
                {{-- Token dan email dari tautan ikut dikirim tanpa terlihat. --}}
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}" autocomplete="username">

                {{-- Galat selain kata sandi (mis. email) tidak punya field, tampil di sini. --}}
                @if ($errors->has('email'))
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <x-feedback.alert color="error" title="Kata sandi belum tersimpan">{{ $errors->first('email') }}</x-feedback.alert>
                @endif

                {{-- Helper di isian pertama dan hanya saat aktif, sama dengan P-02 (Figma: di bawah isian kedua). --}}
                {{-- pb-3: jarak ke isian berikutnya 32px, sama dengan P-02. --}}
                <div class="pb-3">
                    <x-form.input name="password" type="password" label="Kata sandi baru" helper="Minimal 8 karakter." helper-on-focus placeholder="Buat kata sandi baru" autocomplete="new-password" required />
                </div>
                <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi" placeholder="Ketik ulang kata sandi" autocomplete="new-password" required />
                <x-action.button :size="44" class="w-full" submit-loading>Simpan Kata Sandi</x-action.button>
            </form>
        </x-public.auth-card>
    @endif
@endsection
