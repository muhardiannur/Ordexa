{{--
    T-05 Manajemen Menu. owner/menu/form (T-06) meng-extend halaman ini dan mengisi section "laci".

    Data: menu (paginator, pemetaan.produk dan grupOpsi.opsi sudah dimuat), filter (q, kategori,
    status), daftarKategori, kategoriMenu (id, nama, jumlah untuk modal Kelola Kategori), jumlahPerKategori, totalMenu, totalHabis, posTerhubung, namaPaket,
    sisaKuota (null = tanpa batas), banners.
--}}
@extends('layouts.dashboard')

@php
    // Tautan dalam alur setup tetap membawa penanda ?setup; drawer membawa filter yang sedang dipakai.
    $setup = \App\Support\SetupAwal::parameter(request());
    $latar = array_filter($filter) + ($menu->currentPage() > 1 ? ['page' => $menu->currentPage()] : []);
    $alamatTambah = route('menu.create', $latar + $setup);
    $penuh = $sisaKuota === 0;
@endphp

@section('title', 'Menu')
@section('subtitle', 'Kelola item yang tampil di halaman pemesanan pelanggan.')

{{-- Tombol kepala halaman. Saat belum ada menu, impor dan tambah sudah ada di tengah, jadi sisa Kelola Kategori. --}}
@section('actions')
    @if ($totalMenu > 0)
        <x-owner.menu-header-actions :create-href="$alamatTambah" :pos-href="route('pos.index')" :pos-connected="$posTerhubung" :quota-full="$penuh" />
    @else
        {{-- Menu butuh kategori, jadi kategori harus bisa dibuat sebelum ada menu satu pun. --}}
        <x-action.button variant="secondary" type="button" x-data x-on:click="$dispatch('open-modal', 'kelola-kategori')">Kelola Kategori</x-action.button>
    @endif
@endsection

@section('banner')
    {{-- teks sendiri: tidak ada di Figma. TBD: KT-26 --}}
    @if ($penuh)
        <x-feedback.banner color="warning" action-label="Ubah Paket" :action-href="route('subscription.index')">Kuota menu paket {{ $namaPaket }} sudah penuh.</x-feedback.banner>
    @endif
@endsection

@section('content')
    <div class="flex flex-col gap-4">
        @if ($totalMenu === 0)
            <x-owner.menu-empty-state :create-href="$alamatTambah" :pos-href="route('pos.index')" :pos-connected="$posTerhubung" :quota-full="$penuh" />
        @else
            {{-- Pencarian, filter, dan ringkasan jumlah. --}}
            <form method="GET" action="{{ route('menu.index') }}" x-data x-on:change="$el.requestSubmit()" class="flex flex-wrap items-center gap-3">
                @foreach ($setup as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach
                <x-form.search-input name="q" placeholder="Cari nama menu" :value="$filter['q']" live />
                <div class="w-38">
                    <x-form.select name="kategori" variant="plain" label="Kategori" placeholder="Semua kategori" :options="array_combine($daftarKategori, $daftarKategori)" :selected="$filter['kategori']" />
                </div>
                <div class="w-40">
                    <x-form.select name="status" variant="plain" label="Status" placeholder="Semua status" :options="['tersedia' => 'Tersedia', 'habis' => 'Habis']" :selected="$filter['status']" />
                </div>
                {{-- Satu baris dengan pencarian dan filter. teks sendiri: tidak ada di Figma awal. TBD: KT-116 --}}
                <x-action.button variant="secondary" size="40" type="button" x-on:click="$dispatch('open-modal', 'kelola-kategori')">Kelola Kategori</x-action.button>
                <button type="submit" class="sr-only">Cari</button>
                <p class="ml-auto text-body-sm text-text-secondary tabular-nums">
                    {{ \App\Support\Format::angka($totalMenu) }} menu{{ $totalHabis > 0 ? ' · '.\App\Support\Format::angka($totalHabis).' habis' : '' }}
                </p>
            </form>

            {{-- Bagian hasil: diganti langsung saat mengetik di pencarian. --}}
            <div data-hasil-cari="menu" class="flex flex-col gap-4">
            @if ($menu->total() === 0)
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-data.card>
                    <x-feedback.empty-state placement="card" icon="search" title="Tidak ada menu yang cocok" description="Coba kata lain atau ubah filter.">
                        <x-slot:action>
                            <x-action.button variant="secondary" :href="route('menu.index', $setup)">Hapus filter</x-action.button>
                        </x-slot:action>
                    </x-feedback.empty-state>
                </x-data.card>
            @else
                {{-- Tabel menu per kategori; baris habis diredupkan. --}}
                <x-data.table caption="Daftar menu">
                    <x-slot:head>
                        @foreach (['Menu', 'Kategori', 'Harga', 'Opsi', 'Produk POS', 'Tersedia'] as $kolom)
                            <x-data.table.header-cell>{{ $kolom }}</x-data.table.header-cell>
                        @endforeach
                        <x-data.table.header-cell variant="number">Aksi</x-data.table.header-cell>
                    </x-slot:head>

                    @foreach ($menu->getCollection()->groupBy('kategori') as $kategori => $baris)
                        <x-data.table.group-row :colspan="7">{{ $kategori }} · {{ $jumlahPerKategori[$kategori] ?? $baris->count() }} menu</x-data.table.group-row>
                        @foreach ($baris as $m)
                            {{-- Stok habis di POS meredupkan baris dan mengunci saklar, tanpa mengubah pilihan Owner (KT-117). --}}
                            @php
                                $habisStok = $m->stokHabis();
                                $redup = $m->tersedia && ! $habisStok ? '' : 'opacity-50';
                            @endphp
                            <x-data.table.row>
                                <x-data.table.cell variant="menu" :class="$redup" :primary="$m->nama_menu" :secondary="\Illuminate\Support\Str::limit($m->deskripsi ?? 'Belum ada deskripsi', 60)" :photo="$m->foto ? asset('storage/'.$m->foto) : null" />
                                <x-data.table.cell :class="$redup">{{ $m->kategori }}</x-data.table.cell>
                                <x-data.table.cell :class="$redup.' tabular-nums'">{{ \App\Support\Format::rupiah($m->harga) }}</x-data.table.cell>
                                <x-data.table.cell :class="$redup">
                                    <span class="text-text-secondary">{{ $m->grupOpsi->isEmpty() ? '-' : $m->grupOpsi->count().' grup' }}</span>
                                </x-data.table.cell>
                                <x-data.table.cell variant="badge" :class="$redup">
                                    <x-feedback.badge :color="$m->sudahTerpetakan() ? 'success' : 'warning'">{{ $m->sudahTerpetakan() ? 'Terhubung' : 'Belum terhubung' }}</x-feedback.badge>
                                </x-data.table.cell>
                                <x-data.table.cell variant="toggle">
                                    @if ($habisStok)
                                        {{-- Saklar mati dan terkunci selama stok di POS habis; teks sendiri: tidak ada di Figma. --}}
                                        <div class="flex items-center gap-2">
                                            <x-form.toggle :label="'Tersedia: '.$m->nama_menu" hide-label :checked="false" disabled />
                                            <span class="opacity-50">stok habis di Pawoon</span>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('menu.availability', $m) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="tersedia" value="0">
                                            <x-form.toggle name="tersedia" :label="'Tersedia: '.$m->nama_menu" hide-label :checked="$m->tersedia" x-data x-on:change="$el.form.requestSubmit()" />
                                        </form>
                                    @endif
                                </x-data.table.cell>
                                <x-data.table.cell variant="icon-actions">
                                    <x-action.icon-button icon="pencil" :label="'Ubah '.$m->nama_menu" :href="route('menu.edit', ['menu' => $m] + $latar + $setup)" />
                                    <x-action.icon-button icon="trash-2" :label="'Hapus '.$m->nama_menu" variant="danger-outline" x-data x-on:click="$dispatch('open-modal', 'hapus-menu-{{ $m->id_menu }}')" />
                                </x-data.table.cell>
                            </x-data.table.row>
                        @endforeach
                    @endforeach

                    <x-slot:footer>
                        <x-navigation.pagination :paginator="$menu" label="menu" />
                    </x-slot:footer>
                </x-data.table>

                {{-- T-05 Hapus Menu (konfirmasi), satu per baris. --}}
                @foreach ($menu as $m)
                    <x-overlay.confirm-dialog
                        :name="'hapus-menu-'.$m->id_menu"
                        :title="'Hapus '.$m->nama_menu.'?'"
                        description="Menu ini akan hilang dari halaman pemesanan pelanggan. Riwayat pesanan yang memuat menu ini tetap tersimpan."
                        confirm-label="Hapus Menu"
                        variant="danger"
                        :action="route('menu.destroy', $m)"
                        method="DELETE"
                    />
                @endforeach
            @endif
            </div>
        @endif
    </div>

    {{-- Modal kelola kategori selalu ada; modal impor hanya saat POS terhubung. --}}
    @include('owner.menu.category-modal')

    @if ($posTerhubung)
        @include('owner.menu.import-modal', ['buka' => request()->query('impor') === '1' || $errors->has('produk')])
    @endif

    @yield('laci')
@endsection
