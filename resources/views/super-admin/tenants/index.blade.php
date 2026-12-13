{{-- S-02 Daftar Tenant: tab status, pencarian, filter paket, tabel tenant, dialog Tangguhkan dan Nonaktifkan. --}}
@extends('layouts.dashboard')

@section('title', 'Tenant')
@section('subtitle', 'Kelola tenant yang berlangganan Ordexa.')

@php
    // Parameter yang dibawa saat aksi status selesai, supaya daftar kembali ke tab dan halaman yang sama.
    $bawa = array_filter(['tab' => $tab === 'semua' ? null : $tab, 'q' => $filter['q'], 'paket' => $filter['paket'], 'page' => request()->query('page')]);
    $saring = array_filter(['q' => $filter['q'], 'paket' => $filter['paket']]);
@endphp

@section('content')
    <div class="flex flex-col gap-6">
        {{-- Tab status dengan jumlah; pindah tab kembali ke halaman 1 dan membawa pencarian serta filter. --}}
        <div data-hasil-cari="tab">
        <x-navigation.tabs label="Status tenant">
            @foreach ($tabs as $kunci => $t)
                <x-navigation.tabs.item :href="route('admin.tenants.index', $saring + ($kunci === 'semua' ? [] : ['tab' => $kunci]))" :active="$tab === $kunci" :count="$t['jumlah']">{{ $t['label'] }}</x-navigation.tabs.item>
            @endforeach
        </x-navigation.tabs>
        </div>

        {{-- Pencarian nama atau email dan filter paket. --}}
        <form method="GET" action="{{ route('admin.tenants.index') }}" x-data x-on:change="$el.requestSubmit()" class="flex flex-wrap items-center gap-3">
            @if ($tab !== 'semua')
                <input type="hidden" name="tab" value="{{ $tab }}">
            @endif
            <x-form.search-input name="q" placeholder="Cari nama tenant atau email" :value="$filter['q']" live />
            <div class="w-40">
                <x-form.select name="paket" variant="plain" label="Paket" placeholder="Semua paket" :options="$pilihanPaket->pluck('nama_paket', 'id_paket')->all()" :selected="$filter['paket']" />
            </div>
            <button type="submit" class="sr-only">Cari</button>
        </form>

        {{-- Tabel tenant; tanpa kolom pesanan dan Integrasi POS (Super Admin tidak melihat POS tenant). --}}
        <div data-hasil-cari="tabel">
        <x-data.table caption="Daftar tenant">
            <x-slot:head>
                <x-data.table.header-cell>Tenant</x-data.table.header-cell>
                <x-data.table.header-cell>Paket</x-data.table.header-cell>
                <x-data.table.header-cell>Status</x-data.table.header-cell>
                <x-data.table.header-cell>Langganan berakhir</x-data.table.header-cell>
                <x-data.table.header-cell variant="number">Aksi</x-data.table.header-cell>
            </x-slot:head>

            @forelse ($tenant as $t)
                <x-super-admin.tenant-row :tenant="$t" :bawa="$bawa" />
            @empty
                <tr>
                    <td colspan="5">
                        @if (! $adaTenant)
                            <x-feedback.empty-state icon="building-2" title="Belum ada tenant terdaftar" description="Tenant baru muncul di sini setelah mendaftar dan membayar langganan." />
                        @else
                            {{-- teks sendiri: tidak ada di Figma --}}
                            <x-feedback.empty-state icon="search" title="Tidak ada tenant yang cocok" description="Ubah kata kunci, tab, atau filter paket." />
                        @endif
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                <x-navigation.pagination :paginator="$tenant" label="tenant" />
            </x-slot:footer>
        </x-data.table>
        </div>
    </div>

    {{-- Dialog konfirmasi dengan alasan, satu pasang per baris yang boleh ditangguhkan atau dinonaktifkan. --}}
    <div data-hasil-cari="dialog">
    @foreach ($tenant as $t)
        @if (in_array('tangguhkan', $t['aksi'], true))
            <x-overlay.confirm-dialog
                :name="'tangguhkan-'.$t['id_tenant']"
                :title="'Tangguhkan '.$t['nama'].'?'"
                description="Pelanggan akan melihat halaman tutup dan pesanan baru tidak bisa dibuat sampai tenant diaktifkan kembali."
                confirm-label="Tangguhkan"
                variant="danger"
                :action="route('admin.tenants.status', ['tenant' => $t['id_tenant']] + $bawa)"
                method="PATCH"
            >
                <input type="hidden" name="aksi" value="tangguhkan">
                <x-form.textarea name="alasan" label="Alasan" :maxlength="500" :keep-old="false" placeholder="Pembayaran langganan sedang diverifikasi ulang." />
            </x-overlay.confirm-dialog>
        @endif
        @if (in_array('nonaktifkan', $t['aksi'], true))
            <x-overlay.confirm-dialog
                :name="'nonaktifkan-'.$t['id_tenant']"
                :title="'Nonaktifkan '.$t['nama'].'?'"
                description="Pemilik dan pelanggan tidak bisa memakai tenant ini sampai diaktifkan kembali. Data tenant tetap tersimpan."
                confirm-label="Nonaktifkan"
                variant="danger"
                :action="route('admin.tenants.status', ['tenant' => $t['id_tenant']] + $bawa)"
                method="PATCH"
            >
                <input type="hidden" name="aksi" value="nonaktifkan">
                <x-form.textarea name="alasan" label="Alasan" :maxlength="500" :keep-old="false" placeholder="Permintaan pemilik usaha untuk berhenti berlangganan." />
            </x-overlay.confirm-dialog>
        @endif
    @endforeach
    </div>
@endsection
