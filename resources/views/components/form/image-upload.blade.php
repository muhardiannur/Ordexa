{{--
    DS/06 Unggah Gambar (logo T-12, foto menu T-06). hint wajib dari pemanggil karena
    batas ukuran berbeda per halaman. Pratinjau hanya di browser; validasi tetap di server.
    Halaman bisa menitipkan pratinjau lewat peristiwa window "pratinjau-gambar" ({ nama, url }).
    Form harus memakai enctype="multipart/form-data".
--}}
@props([
    'name',
    'id' => null,
    'hint',
    'current' => null,
    'accept' => 'image/png,image/jpeg',
    'emptyLabel' => 'Unggah foto',
    'changeLabel' => 'Ganti foto',
    'alt' => '',
    'error' => null,
])

@php
    $id ??= $name;
    $error ??= isset($errors) ? $errors->first($name) : null;
@endphp

<div
    x-data="{
        pratinjau: @js($current),
        sementara: null,
        asal: @js($current),

        // Pratinjau titipan halaman; tidak mengganti foto tersimpan atau berkas pilihan pengguna.
        titipan(detail) {
            if (detail.nama !== @js($name) || this.asal || this.sementara) return;
            this.pratinjau = detail.url || null;
        },

        // Pratinjau gambar yang baru dipilih sebelum diunggah.
        pilih(event) {
            const file = event.target.files[0];
            if (! file) return;
            if (this.sementara) URL.revokeObjectURL(this.sementara);
            this.sementara = URL.createObjectURL(file);
            this.pratinjau = this.sementara;
        },
    }"
    x-on:pratinjau-gambar.window="titipan($event.detail)"
    class="flex w-32 flex-col items-center gap-2"
>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        aria-describedby="{{ $id }}-help"
        @if ($error) aria-invalid="true" @endif
        x-on:change="pilih($event)"
        {{ $attributes->class('peer sr-only') }}
    >

    <label
        for="{{ $id }}"
        class="flex size-32 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-lg border peer-focus-visible:shadow-focus {{ $error ? 'border-error-main' : 'border-border-strong' }}"
        x-bind:class="pratinjau ? 'border-transparent bg-bg-surface-hover' : 'border-dashed bg-bg-background'"
    >
        {{-- Pratinjau gambar. --}}
        <template x-if="pratinjau">
            <img x-bind:src="pratinjau" x-on:error="pratinjau = null" alt="{{ $alt }}" class="size-full object-cover">
        </template>
        <span x-show="! pratinjau" class="flex flex-col items-center gap-2">
            <x-icon name="image-plus" :size="24" class="text-icon-secondary" />
            <span class="text-caption text-text-secondary">{{ $emptyLabel }}</span>
        </span>
    </label>

    {{-- Tautan ganti gambar. --}}
    <label for="{{ $id }}" x-show="pratinjau" x-cloak class="cursor-pointer text-body-sm-strong text-text-link">
        {{ $changeLabel }}
    </label>

    <p id="{{ $id }}-help" class="text-center text-caption {{ $error ? 'text-error-strong' : 'text-text-muted' }}">{{ $error ?: $hint }}</p>
</div>
