{{--
    DS/12 Baris Pemetaan (T-14). Dipakai di dalam x-data halaman yang punya nilai(), pilih(), dan
    terpakai(). produk: id_produk_pos, nama, sku, kategori, harga, id_menu (tersimpan), id_menu_tampil, status.
    Pilihan tidak diberi name; yang dikirim hanya perubahan lewat isian tersembunyi milik halaman.
--}}
@props([
    'produk',
    'menus',
])

@php
    $id = (string) $produk['id_produk_pos'];
    $awal = (string) ($produk['id_menu'] ?? '');
    $tampil = (string) (array_key_exists('id_menu_tampil', $produk) ? $produk['id_menu_tampil'] : $awal);
    $hilang = $produk['status'] === 'tidak_ditemukan';
    // Penulisan nilai ke ekspresi Alpine.
    $idJs = \Illuminate\Support\Js::from($id)->toHtml();
    $argumen = $idJs.', '.\Illuminate\Support\Js::from($awal)->toHtml();
    // Menu yang masih dipegang produk lain tidak bisa dipilih.
    $dipakai = fn (array $m): bool => $m['dipakai_oleh'] !== null && (string) $m['dipakai_oleh'] !== $id;
    // Produk yang hilang hanya boleh tetap atau dilepas.
    $terkunci = fn (array $m): bool => $hilang && $awal !== (string) $m['id_menu'];
@endphp

<x-data.table.row {{ $attributes }}>
    <x-data.table.cell variant="stacked" :primary="$produk['nama']" :secondary="collect([$produk['sku'], $produk['kategori']])->filter()->implode(' · ')" />
    <x-data.table.cell class="tabular-nums">{{ \App\Support\Format::rupiah($produk['harga']) }}</x-data.table.cell>

    {{-- Pilihan menu Ordexa pasangan produk ini. --}}
    <x-data.table.cell>
        <div class="w-64">
            <x-form.select
                :name="'pilih_'.md5($id)"
                variant="plain"
                :label="'Menu Ordexa untuk '.$produk['nama']"
                :selected="$tampil"
                x-effect="$el.value = nilai({!! $argumen !!}); kosong = $el.value === ''"
                x-on:input="pilih({!! $idJs !!}, $el.value, {!! \Illuminate\Support\Js::from($awal) !!})"
            >
                <option value="" @selected($tampil === '')>Pilih menu Ordexa</option>
                @foreach ($menus as $m)
                    {{-- teks sendiri: tidak ada di Figma (keterangan "sudah terpakai" dari dokumen) --}}
                    <option
                        value="{{ $m['id_menu'] }}"
                        @selected($tampil === (string) $m['id_menu'])
                        @disabled($dipakai($m) || $terkunci($m))
                        x-bind:disabled="{!! $terkunci($m) ? 'true' : 'terpakai('.$m['id_menu'].', '.$idJs.')' !!}"
                        x-text="{!! \Illuminate\Support\Js::from($m['nama']) !!} + (terpakai({{ $m['id_menu'] }}, {!! $idJs !!}) ? ' (sudah terpakai)' : '')"
                    >{{ $m['nama'] }}{{ $dipakai($m) ? ' (sudah terpakai)' : '' }}</option>
                @endforeach
            </x-form.select>
        </div>
    </x-data.table.cell>

    {{-- Status mengikuti pilihan yang sedang tampil, termasuk yang belum disimpan. --}}
    <x-data.table.cell variant="badge">
        @if ($hilang)
            <span x-show="nilai({!! $argumen !!}) !== ''">
                <x-feedback.badge color="warning">Tidak ada di POS</x-feedback.badge>
            </span>
        @else
            <span x-show="nilai({!! $argumen !!}) !== ''" @if ($tampil === '') x-cloak @endif>
                <x-feedback.badge color="success">Terhubung</x-feedback.badge>
            </span>
        @endif
        <span x-show="nilai({!! $argumen !!}) === ''" @if ($tampil !== '') x-cloak @endif>
            <x-feedback.badge color="neutral-dashed">Tidak dihubungkan</x-feedback.badge>
        </span>
    </x-data.table.cell>
</x-data.table.row>
