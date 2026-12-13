{{--
    P-02 Registrasi: Akun & Usaha (langkah 1 dari 2).
    Field: nama_usaha, nama, email, password, setuju. Galat inline dari $errors.
    Data: verifikasi = null atau ['email', 'jeda' (detik sebelum kirim ulang), 'galat', 'info'] untuk modal kode email.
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
        <form method="POST" action="{{ url('/daftar') }}" class="flex flex-col gap-5" novalidate>
            @csrf

            {{-- Satu kelompok isian tanpa judul "DATA USAHA" dan "AKUN OWNER" (diputuskan 27 Nov 2026). --}}
            <div class="flex flex-col gap-4 pb-1">
                <x-form.input name="nama_usaha" label="Nama usaha" placeholder="Contoh: Kedai Rimbun" autocomplete="organization" required />
                <x-form.input name="nama" label="Nama lengkap" placeholder="Nama pemilik usaha" autocomplete="name" required />
                <x-form.input name="email" type="email" label="Email Usaha" placeholder="nama@email.com" autocomplete="email" required />
                <x-form.input name="password" type="password" label="Kata sandi" helper="Minimal 8 karakter." helper-on-focus placeholder="Buat kata sandi" autocomplete="new-password" required />
            </div>

            {{-- Persetujuan syarat wajib dicentang. Di layar sentuh area tekannya tetap 44px tanpa menambah jarak. --}}
            <div class="flex flex-col gap-2">
                <x-form.checkbox
                    name="setuju"
                    wrapper-class="pointer-coarse:-my-3"
                    :checked="(bool) old('setuju')"
                    :aria-describedby="$errors->has('setuju') ? 'setuju-galat' : null"
                    required
                >
                    <span class="text-body-sm text-text-primary">Saya setuju dengan <span class="underline">Syarat &amp; Ketentuan Ordexa</span></span>
                </x-form.checkbox>
                @error('setuju')
                    <p id="setuju-galat" class="text-caption text-error-strong">{{ $message }}</p>
                @enderror
            </div>

            <x-action.button :size="44" class="w-full" submit-loading>Lanjut ke Pilih Paket</x-action.button>
        </form>

        {{-- Di bawah tombol, bukan di kanan atas (diputuskan 27 Nov 2026; jarak 24px dari tombol). --}}
        <x-action.link :href="url('/masuk')" prompt="Sudah punya akun?" class="text-center">Masuk</x-action.link>
    </div>

    {{-- Modal kode verifikasi email; hanya bisa ditutup lewat "Ganti email". --}}
    @if ($verifikasi ?? null)
        <x-overlay.modal name="verifikasi-email" bare :dismissible="false" :focus-panel="false" show>
            <div class="flex flex-col gap-5">
                <div class="flex flex-col items-center gap-2 text-center">
                    <span class="flex size-16 items-center justify-center rounded-full bg-primary-subtle">
                        <x-icon name="mail" :size="32" class="text-primary-strong" />
                    </span>
                    <h2 id="verifikasi-email-title" class="text-h3 text-text-primary">Cek email kamu</h2>
                    <p class="text-body-sm text-text-secondary">
                        Masukkan kode 6 angka yang kami kirim ke
                        <span class="block break-all text-body-sm-strong text-text-primary">{{ $verifikasi['email'] }}</span>
                    </p>
                </div>

                {{-- teks sendiri: tidak ada di Figma --}}
                @if ($verifikasi['info'] && ! $verifikasi['galat'])
                    <p role="status" class="text-center text-caption text-success-strong">{{ $verifikasi['info'] }}</p>
                @endif

                {{-- Isian kode. --}}
                <form method="POST" action="{{ url('/daftar/verifikasi') }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <x-form.input name="kode" label="Kode verifikasi" :error="$verifikasi['galat']" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 angka" required autofocus />
                    <x-action.button :size="44" class="w-full" submit-loading>Verifikasi</x-action.button>
                </form>

                {{-- Kirim ulang (menunggu hitungan habis) dan ganti email. --}}
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <form
                        method="POST"
                        action="{{ url('/daftar/verifikasi/kirim-ulang') }}"
                        x-data="{ sisa: {{ (int) $verifikasi['jeda'] }} }"
                        x-init="setInterval(() => { if (sisa > 0) sisa-- }, 1000)"
                    >
                        @csrf
                        <x-action.button variant="ghost" submit-loading :disabled="$verifikasi['jeda'] > 0" disabled-when="sisa > 0">
                            <span class="tabular-nums" x-text="sisa > 0 ? 'Kirim ulang (' + sisa + ')' : 'Kirim ulang'">Kirim ulang</span>
                        </x-action.button>
                    </form>
                    <x-action.button variant="ghost" x-on:click="$el.closest('dialog').close(); $nextTick(() => document.getElementById('email')?.focus())">Ganti email</x-action.button>
                </div>
            </div>
        </x-overlay.modal>
    @endif
@endsection
