{{--
    T-12 Profil Usaha.

    Data: namaUsaha, alamat, logoUrl, tautan, tautanTampil, jam (7 hari: buka, mulai, selesai),
    belumLengkap, tersimpanPada.
--}}
@extends('layouts.dashboard')

@section('title', 'Profil Usaha')
@section('subtitle', 'Informasi ini tampil di halaman pemesanan pelanggan dan struk digital.')

@php
    // Sesudah gagal validasi, isian dianggap sudah diubah supaya tombol tetap bisa ditekan.
    $adaGalat = $errors->any();
    $baruTersimpan = $tersimpanPada !== null && ! $adaGalat;
    $bolehAwal = filled(old('nama_usaha', $namaUsaha)) && filled(old('alamat', $alamat)) && ! $baruTersimpan;
@endphp

{{-- Tombol simpan di kepala halaman; mati selama belum lengkap atau belum ada perubahan. --}}
@section('actions')
    <div
        x-data="{ boleh: @js($bolehAwal), berubah: false }"
        x-on:profil-status.window="boleh = $event.detail.boleh; berubah = $event.detail.berubah"
        class="flex flex-wrap items-center gap-4"
    >
        @if ($baruTersimpan)
            <p x-show="! berubah" class="text-caption text-text-muted tabular-nums">Semua perubahan tersimpan · {{ $tersimpanPada }}</p>
        @endif
        <x-action.button form="form-profil" submit-loading disabled-when="! boleh" :disabled="! $bolehAwal" class="w-44">Simpan Perubahan</x-action.button>
    </div>
@endsection

@section('content')
    <form
        id="form-profil"
        method="POST"
        action="{{ \App\Support\SetupAwal::tujuan(request(), 'profile.update') }}"
        enctype="multipart/form-data"
        class="flex flex-col gap-4"
        x-data="{
            berubah: false,

            // Beri tahu tombol simpan apakah isian wajib sudah ada dan ada yang diubah.
            periksa() {
                const isi = (nama) => this.$root.elements[nama].value.trim() !== '';
                const lengkap = isi('nama_usaha') && isi('alamat');
                this.$dispatch('profil-status', { boleh: lengkap && (this.berubah || ! @js($baruTersimpan)), berubah: this.berubah });
            },
        }"
        x-on:input="berubah = true; periksa()"
        x-on:change="berubah = true; periksa()"
    >
        @csrf
        @method('PUT')

        <div class="grid items-stretch gap-4 xl:grid-cols-2">
            {{-- Logo, nama, alamat, dan tautan halaman menu. --}}
            <x-data.card title="Identitas usaha">
                <x-form.image-upload name="logo" hint="PNG atau JPG, maks. 1 MB" :current="$logoUrl" empty-label="Unggah" change-label="Ganti logo" alt="Logo usaha" />
                <x-form.input name="nama_usaha" label="Nama usaha" :value="$namaUsaha" maxlength="150" required />
                <x-form.textarea name="alamat" label="Alamat" :value="$alamat" maxlength="500" over-limit-message="Alamat maksimal 500 karakter." placeholder="Tulis alamat lengkap usaha" required />

                {{-- Alamat halaman menu dengan tombol salin. --}}
                <div
                    x-data="{
                        tautan: @js($tautan),

                        // Salin tautan; cara lama dipakai bila browser menolak clipboard (misalnya tanpa HTTPS).
                        async salin() {
                            try {
                                await navigator.clipboard.writeText(this.tautan);
                            } catch (e) {
                                this.$refs.salinan.select();
                                if (! document.execCommand('copy')) {
                                    {{-- teks sendiri: tidak ada di Figma --}}
                                    this.$dispatch('toast', { variant: 'error', message: 'Tautan gagal disalin. Salin manual dari kotak tautan.' });
                                    return;
                                }
                            }
                            this.$dispatch('toast', { variant: 'success', message: 'Tautan halaman menu disalin' });
                        },
                    }"
                >
                    <x-form.field id="tautan-menu" label="Tautan halaman menu" helper="Dipakai oleh semua kode QR meja.">
                        <div class="relative flex h-11 items-center gap-2 rounded-md border border-border-default bg-bg-surface-hover pr-1.5 pl-3">
                            <output id="tautan-menu" class="min-w-0 flex-1 truncate text-body-sm text-text-secondary">{{ $tautanTampil }}</output>
                            <input x-ref="salinan" type="text" value="{{ $tautan }}" readonly tabindex="-1" aria-hidden="true" class="sr-only">
                            <x-action.icon-button icon="copy" label="Salin tautan" variant="ghost" x-on:click="salin()" />
                        </div>
                    </x-form.field>
                </div>
            </x-data.card>

            {{-- Jam buka per hari; saklar mati berarti libur. --}}
            <x-data.card title="Jam operasional">
                <p class="-mt-3 text-caption text-text-muted">Di luar jam ini, pelanggan melihat halaman tutup.</p>

                <div class="flex flex-col gap-4">
                    @foreach (\App\Support\JamOperasional::HARI as $hari => $label)
                        <div class="flex flex-wrap items-start gap-x-6 gap-y-2" role="group" aria-label="{{ $label }}">
                            <span class="flex h-10 w-16 items-center text-label text-text-primary">{{ $label }}</span>
                            <span class="flex h-10 items-center">
                                <x-form.toggle :name="'jam['.$hari.'][buka]'" :label="'Buka hari '.$label" hide-label :checked="(bool) old('jam.'.$hari.'.buka', $adaGalat ? false : $jam[$hari]['buka'])" />
                            </span>
                            <div class="flex items-start gap-3">
                                <div class="w-28 sm:w-35">
                                    <x-form.input :name="'jam['.$hari.'][mulai]'" :size="40" :value="$jam[$hari]['mulai'] ? str_replace(':', '.', $jam[$hari]['mulai']) : null" placeholder="--.--" inputmode="decimal" maxlength="5" aria-label="Jam buka {{ $label }}" />
                                </div>
                                <span class="flex h-10 items-center text-body-sm text-text-muted" aria-hidden="true">-</span>
                                <div class="w-28 sm:w-35">
                                    <x-form.input :name="'jam['.$hari.'][selesai]'" :size="40" :value="$jam[$hari]['selesai'] ? str_replace(':', '.', $jam[$hari]['selesai']) : null" placeholder="--.--" inputmode="decimal" maxlength="5" aria-label="Jam tutup {{ $label }}" />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-data.card>
        </div>

        {{-- Pengingat selama profil belum lengkap. --}}
        @if ($belumLengkap)
            <p class="flex items-start gap-2 text-caption text-text-secondary">
                <x-icon name="info" :size="16" class="text-icon-secondary" />
                <span>Lengkapi alamat dan jam operasional supaya pelanggan tahu kapan bisa memesan.</span>
            </p>
        @endif
    </form>
@endsection
