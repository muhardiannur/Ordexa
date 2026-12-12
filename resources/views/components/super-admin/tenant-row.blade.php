{{--
    DS/13 Baris Tenant (S-02): logo, nama, email, paket, status, langganan berakhir, menu aksi.
    tenant: baris dari TenantController (nama, email, paket, status, berakhir, aksi, id_tenant).
    bawa: parameter query yang dibawa ke tujuan aksi (tab, pencarian, filter, halaman).
    Dialog Tangguhkan dan Nonaktifkan dirender sekali per baris di luar tabel oleh halaman.
--}}
@props([
    'tenant',
    'bawa' => [],
])

@php
    $status = $tenant['status'];
    // Tenant tidak aktif tampil lebih pudar di kolom tanggal (Figma).
    $redup = $status !== \App\Enums\TenantStatus::Aktif;
    $id = $tenant['id_tenant'];
@endphp

<x-data.table.row>
    {{-- Logo, nama usaha, dan email Owner. --}}
    <x-data.table.cell>
        <div class="flex items-center gap-3">
            <x-data.avatar variant="logo" :size="40" :name="$tenant['nama']" />
            <div class="flex min-w-0 flex-col gap-0.5">
                <a href="{{ route('admin.tenants.show', $id) }}" class="rounded-sm text-label text-text-primary hover:underline">{{ $tenant['nama'] }}</a>
                <span class="text-caption text-text-muted">{{ $tenant['email'] ?? '-' }}</span>
            </div>
        </div>
    </x-data.table.cell>
    <x-data.table.cell>{{ $tenant['paket'] ?? '-' }}</x-data.table.cell>
    <x-data.table.cell variant="badge"><x-feedback.badge :color="$status->color()">{{ $status->label() }}</x-feedback.badge></x-data.table.cell>
    <x-data.table.cell :class="$redup ? 'tabular-nums text-text-muted' : 'tabular-nums'">{{ $tenant['berakhir'] ? \App\Support\Format::tanggal($tenant['berakhir']) : '-' }}</x-data.table.cell>

    {{-- Menu aksi sesuai status tenant. --}}
    <x-data.table.cell variant="menu-actions">
        <x-navigation.dropdown :id="'aksi-tenant-'.$id" :label="'Menu aksi '.$tenant['nama']">
            <x-navigation.dropdown.item :href="route('admin.tenants.show', $id)" icon="eye">Lihat detail</x-navigation.dropdown.item>
            @if (in_array('tangguhkan', $tenant['aksi'], true))
                <x-navigation.dropdown.item icon="pause" x-on:click="$dispatch('open-modal', 'tangguhkan-{{ $id }}')">Tangguhkan</x-navigation.dropdown.item>
            @endif
            @if (in_array('aktifkan', $tenant['aksi'], true))
                {{-- Aktifkan kembali tidak merusak data, jadi tanpa dialog konfirmasi. --}}
                <form method="POST" action="{{ route('admin.tenants.status', ['tenant' => $id] + $bawa) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="aksi" value="aktifkan">
                    <x-navigation.dropdown.item type="submit" icon="play">Aktifkan kembali</x-navigation.dropdown.item>
                </form>
            @endif
            @if (in_array('nonaktifkan', $tenant['aksi'], true))
                <x-navigation.dropdown.item icon="power" x-on:click="$dispatch('open-modal', 'nonaktifkan-{{ $id }}')">Nonaktifkan</x-navigation.dropdown.item>
            @endif
        </x-navigation.dropdown>
    </x-data.table.cell>
</x-data.table.row>
