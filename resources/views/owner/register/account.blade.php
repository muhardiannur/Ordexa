{{--
    P-02 Registrasi: Akun & Usaha (langkah 1 dari 2).
    Field: nama_usaha, nama, email, password, setuju. Galat inline dari $errors.
    TBD: KT-77 halaman Syarat & Ketentuan belum ada, jadi belum bertautan.
--}}
@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
    <div class="flex flex-col gap-6">
        {{-- Penanda langkah 1 dari 2. --}}
        <x-public.registration-stepper :current="1" />

        {{-- Judul halaman. --}}
        <div class="flex flex-col gap-1">
            <h1 class="text-h2 text-text-primary">Buat akun Owner</h1>
            <p class="text-body-sm text-text-secondary">Data ini dipakai untuk masuk ke dasbor dan tampil di halaman pemesanan pelanggan.</p>
        </div>

        {{-- Form data usaha dan akun Owner. --}}
        <form method="POST" action="{{ url('/daftar') }}" class="flex flex-col gap-6" novalidate>
            @csrf

            {{-- Satu kelompok isian tanpa judul "DATA USAHA" dan "AKUN OWNER" (diputuskan 27 Nov 2026). --}}
            {{-- pb-2: jarak ke checkbox 32px, memberi napas untuk helper kata sandi yang melayang. --}}
            <div class="flex flex-col gap-4 pb-2">
                <x-form.input name="nama_usaha" label="Nama usaha" placeholder="Contoh: Kedai Rimbun" autocomplete="organization" required />
                <x-form.input name="nama" label="Nama lengkap" placeholder="Nama pemilik usaha" autocomplete="name" required />
                <x-form.input name="email" type="email" label="Email Usaha" placeholder="nama@email.com" autocomplete="email" required />
                <x-form.input name="password" type="password" label="Kata sandi" helper="Minimal 8 karakter." helper-on-focus placeholder="Buat kata sandi" autocomplete="new-password" required />
            </div>

            {{-- Persetujuan syarat wajib dicentang. --}}
            <div class="flex flex-col gap-2">
                <x-form.checkbox
                    name="setuju"
                    label="Saya setuju dengan Syarat & Ketentuan Ordexa"
                    :checked="(bool) old('setuju')"
                    :aria-describedby="$errors->has('setuju') ? 'setuju-galat' : null"
                    required
                />
                @error('setuju')
                    <p id="setuju-galat" class="text-caption text-error-strong">{{ $message }}</p>
                @enderror
            </div>

            <x-action.button :size="44" class="w-full" submit-loading>Lanjut ke Pilih Paket</x-action.button>
        </form>

        {{-- Di bawah tombol, bukan di kanan atas (diputuskan 27 Nov 2026; jarak 32px dari tombol). --}}
        <x-action.link :href="url('/masuk')" prompt="Sudah punya akun?" class="pt-2 text-center">Masuk</x-action.link>
    </div>
@endsection
