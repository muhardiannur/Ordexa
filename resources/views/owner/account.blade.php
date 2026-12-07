{{--
    T-16 Akun Saya.

    Data: nama, email (yang tersimpan), emailTertunda (email baru yang menunggu konfirmasi),
    masaTautan (menit). Dua form terpisah: Data diri (PUT account.update) dan Kata sandi
    (PUT account.password). Nama isian kedua form berbeda, jadi galat dari satu form tidak
    tampil di form lain. Email baru baru dipakai setelah tautan di email itu dibuka.
--}}
@extends('layouts.dashboard')

@section('title', 'Akun Saya')

@php
    // Sesudah gagal validasi, isian lama dipakai supaya tombol simpan dan isian kata sandi langsung sesuai.
    $emailTersimpan = \Illuminate\Support\Str::lower($email);
    $namaIsi = (string) old('nama', $nama);
    $emailIsi = \Illuminate\Support\Str::lower(trim((string) old('email', $email)));
    $emailBerubahAwal = $emailIsi !== $emailTersimpan;
    $berubahAwal = $emailBerubahAwal || trim($namaIsi) !== $nama;
@endphp

@section('content')
    <div class="grid items-stretch gap-4 xl:grid-cols-2">
        {{-- Kartu data diri: nama dan email untuk masuk. --}}
        <x-data.card title="Data diri">
            {{-- Email baru yang belum dikonfirmasi: email lama tetap dipakai sampai tautan dibuka. --}}
            @if ($emailTertunda)
                <x-feedback.alert color="info" title="Email baru menunggu konfirmasi">
                    <p>Buka tautan yang kami kirim ke <span class="break-words text-body-sm-strong">{{ $emailTertunda }}</span> (berlaku {{ $masaTautan }} menit). Sampai itu, masuk tetap memakai <span class="break-words">{{ $email }}</span>.</p>

                    {{-- Kirim ulang dan batalkan memakai form sendiri, terpisah dari form data diri. --}}
                    <div class="flex flex-wrap gap-2 pt-2">
                        <form method="POST" action="{{ route('account.email.resend') }}">
                            @csrf
                            <x-action.button variant="secondary" :size="28" submit-loading>Kirim Ulang</x-action.button>
                        </form>
                        <form method="POST" action="{{ route('account.email.cancel') }}">
                            @csrf
                            @method('DELETE')
                            <x-action.button variant="ghost" :size="28" submit-loading>Batalkan</x-action.button>
                        </form>
                    </div>
                </x-feedback.alert>
            @endif

            <form
                method="POST"
                action="{{ route('account.update') }}"
                novalidate
                class="flex flex-1 flex-col gap-6"
                x-data="{
                    awal: { nama: @js($nama), email: @js($emailTersimpan) },
                    emailBaru: @js($emailIsi),
                    emailBerubah: @js($emailBerubahAwal),
                    berubah: @js($berubahAwal),
                    yakin: false,

                    // Isian dibaca langsung dari form supaya isian otomatis browser ikut terhitung.
                    periksa() {
                        const nama = this.$root.elements['nama'].value.trim();
                        this.emailBaru = this.$root.elements['email'].value.trim().toLowerCase();
                        this.emailBerubah = this.emailBaru !== this.awal.email;
                        this.berubah = this.emailBerubah || nama !== this.awal.nama;
                    },

                    // Ganti email ditahan dulu sampai Owner melihat email barunya di dialog.
                    kirim(event) {
                        if (this.emailBerubah && ! this.yakin) {
                            event.preventDefault();
                            this.$dispatch('open-modal', 'ganti-email');
                        }
                    },
                }"
                x-on:input="periksa()"
                x-on:change="periksa()"
                x-on:submit="kirim($event)"
                x-on:confirm="if ($event.detail === 'ganti-email') { yakin = true; $dispatch('close-modal', 'ganti-email'); $nextTick(() => $el.requestSubmit()) }"
            >
                @csrf
                @method('PUT')

                <x-form.input name="nama" label="Nama lengkap" :value="$nama" maxlength="150" autocomplete="name" required />
                <x-form.input name="email" type="email" label="Email" :value="$email" maxlength="255" autocomplete="email" required />

                {{-- Kata sandi hanya diminta saat email diganti. --}}
                <div x-show="emailBerubah" @unless ($emailBerubahAwal) x-cloak @endunless>
                    <x-form.input name="sandi_saat_ini" type="password" label="Kata sandi saat ini" autocomplete="current-password" helper="Wajib diisi untuk mengganti email." />
                </div>

                {{-- Tombol simpan di bawah kartu; mati selama belum ada perubahan. --}}
                <div class="mt-auto flex justify-end pt-2">
                    <x-action.button submit-loading disabled-when="! berubah" :disabled="! $berubahAwal" class="w-44">Simpan Perubahan</x-action.button>
                </div>

                {{-- Cek email baru sebelum tautan konfirmasi dikirim ke sana. --}}
                <x-overlay.confirm-dialog
                    name="ganti-email"
                    title="Ganti email masuk?"
                    description="Kami kirim tautan konfirmasi ke email di bawah ini. Email masuk baru berlaku setelah tautan itu dibuka."
                    confirm-label="Kirim Tautan"
                >
                    <p class="flex h-11 items-center rounded-md border border-border-default bg-bg-surface-hover px-3 text-body-sm-strong text-text-primary">
                        <span class="truncate" x-text="emailBaru"></span>
                    </p>
                </x-overlay.confirm-dialog>
            </form>
        </x-data.card>

        {{-- Kartu ganti kata sandi. --}}
        <x-data.card title="Kata sandi">
            <form
                method="POST"
                action="{{ route('account.password') }}"
                novalidate
                class="flex flex-1 flex-col gap-6"
                x-data="{
                    lengkap: false,

                    // Tombol aktif setelah ketiga isian terisi.
                    periksa() {
                        this.lengkap = ['sandi_lama', 'sandi_baru', 'sandi_baru_confirmation'].every((nama) => this.$root.elements[nama].value !== '');
                    },
                }"
                x-on:input="periksa()"
                x-on:change="periksa()"
            >
                @csrf
                @method('PUT')

                <x-form.input name="sandi_lama" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                {{-- Helper hanya tampil saat isian aktif, sama dengan P-02 dan P-07; melayang di jarak 24px antarisian. --}}
                <x-form.input name="sandi_baru" type="password" label="Kata sandi baru" helper="Minimal 8 karakter." helper-on-focus autocomplete="new-password" required />
                <x-form.input name="sandi_baru_confirmation" type="password" label="Ulangi kata sandi baru" autocomplete="new-password" required />

                {{-- Akibat ganti kata sandi, ditulis sebelum Owner menekan tombol. --}}
                <p class="flex items-start gap-2 text-caption text-text-secondary">
                    <x-icon name="info" :size="16" class="shrink-0 text-icon-secondary" />
                    <span>Setelah diganti, perangkat lain yang memakai akun ini otomatis keluar.</span>
                </p>

                <div class="mt-auto flex justify-end pt-2">
                    <x-action.button submit-loading disabled-when="! lengkap" :disabled="true" class="w-44">Ganti Kata Sandi</x-action.button>
                </div>
            </form>
        </x-data.card>
    </div>
@endsection
