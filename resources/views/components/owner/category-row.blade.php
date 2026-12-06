{{--
    DS/12 Baris Kategori (T-05, modal Kelola Kategori). Dipakai di dalam x-data modal yang punya buka, nama, galat,
    asal(), mulai(), batal(), dan kembar(). kategori: id, nama, jumlah. Hapus aktif hanya bila jumlah menu 0;
    bila masih punya menu, tombol hapus redup dan tooltip-nya menjelaskan kenapa. Dialog konfirmasi hapus ada di luar baris.
--}}
@props([
    'kategori',
])

@php
    $id = $kategori['id'];
    // Batas panjang nama, sama dengan aturan di service.
    $maks = \App\Services\Menu\KategoriMenu::MAKS_NAMA;
@endphp

<li {{ $attributes->class("flex flex-col gap-2 py-3") }}>
    {{-- Tampilan biasa: nama, jumlah menu, tombol ubah nama dan hapus. --}}
    <div x-show="buka !== '{{ $id }}'" class="flex items-center justify-between gap-3">
        <span class="min-w-0 flex-1 truncate text-body-sm text-text-primary">{{ $kategori['nama'] }}</span>
        <span class="text-body-sm text-text-secondary tabular-nums">{{ $kategori['jumlah'] }} menu</span>
        <div class="flex items-center gap-1">
            <x-action.icon-button icon="pencil" label="Ubah nama" x-on:click="mulai('{{ $id }}')" />
            @if ($kategori['jumlah'] === 0)
                {{-- Hapus yang bisa dipakai berwarna bahaya, supaya beda dengan yang tertahan. --}}
                <x-action.icon-button icon="trash-2" label="Hapus kategori" variant="danger-outline" x-on:click="$dispatch('open-modal', 'hapus-kategori-{{ $id }}')" />
            @else
                <x-action.icon-button icon="trash-2" :label="'Pindahkan dulu '.$kategori['jumlah'].' menu ke kategori lain untuk menghapus.'" disabled />
            @endif
        </div>
    </div>

    {{-- Mengubah nama: isian, Batal, dan Simpan. Simpan mati bila kosong, tidak berubah, atau nama sudah dipakai. --}}
    <form x-show="buka === '{{ $id }}'" x-cloak method="POST" action="{{ route('menu.categories.update', $id) }}" class="flex flex-col gap-2">
        @csrf
        @method('PUT')
        <input type="hidden" name="_buka" value="{{ $id }}">
        <div class="flex items-end gap-2">
            <div class="min-w-0 flex-1">
                <x-form.input name="nama" id="kategori-ubah-{{ $id }}" label="Nama kategori" maxlength="{{ $maks }}" error="" x-model="nama" />
            </div>
            <x-action.button variant="secondary" :size="44" x-on:click="batal()">Batal</x-action.button>
            <x-action.button type="submit" :size="44" disabled-when="nama.trim() === '' || nama.trim() === asal(buka) || kembar(buka) !== null">Simpan</x-action.button>
        </div>
        <p x-show="galat !== '' && buka === '{{ $id }}'" x-cloak role="alert" class="text-caption text-error-strong" x-text="galat"></p>
        <template x-if="kembar({{ $id }})">
            <p class="text-caption text-error-strong" x-text="`Kategori ${kembar({{ $id }}).nama} sudah ada.`"></p>
        </template>
    </form>
</li>
