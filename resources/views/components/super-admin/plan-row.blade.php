{{--
    DS/13 Baris Paket (S-04), ditampilkan sebagai kartu paket sesuai frame Figma "Paket/Basic".
    plan: baris dari SubscriptionPlanController (nama, deskripsi, harga, maks_menu, maks_meja, laporan_penjualan,
    ekspor, status, tenant, id_paket). Tombol Ubah Paket membuka drawer "ubah-paket-{id}".
    Status Nonaktif dan menu titik tiga tidak digambar di Figma; teks sendiri sesuai docs paket.md.
--}}
@props([
    'plan',
])

@php
    $aktif = $plan['status'] === \App\Enums\PlanStatus::Aktif;
    $id = $plan['id_paket'];

    // Daftar batas fitur; fitur yang tidak termasuk paket diberi tanda strip dan teks redup.
    $fitur = [
        [true, $plan['maks_menu'] === null ? 'Menu tanpa batas' : \App\Support\Format::angka($plan['maks_menu']).' menu'],
        [true, $plan['maks_meja'] === null ? 'Meja tanpa batas' : \App\Support\Format::angka($plan['maks_meja']).' meja'],
        // Integrasi POS selalu termasuk di semua paket (KT-10).
        [true, 'Integrasi POS Pawoon'],
        [$plan['laporan_penjualan'], 'Laporan penjualan'],
        [$plan['ekspor'], 'Ekspor CSV/Excel'],
    ];
@endphp

<section {{ $attributes->class('flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6') }}>
    {{-- Nama paket, jumlah tenant pemakai, dan menu aktifkan atau nonaktifkan. --}}
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-h4 text-text-primary">{{ $plan['nama'] }}</h2>
        <div class="flex items-center gap-2">
            @unless ($aktif)
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-feedback.badge color="neutral-dashed">Nonaktif</x-feedback.badge>
            @endunless
            <x-feedback.badge>Dipakai {{ \App\Support\Format::angka($plan['tenant']) }} tenant</x-feedback.badge>
            <x-navigation.dropdown :id="'aksi-paket-'.$id" :label="'Menu aksi paket '.$plan['nama']">
                <form method="POST" action="{{ route('admin.plans.status', $id) }}">
                    @csrf
                    @method('PATCH')
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <x-navigation.dropdown.item type="submit" :icon="$aktif ? 'power' : 'play'">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan kembali' }}</x-navigation.dropdown.item>
                </form>
            </x-navigation.dropdown>
        </div>
    </div>

    {{-- Harga per bulan dan deskripsi. --}}
    <p class="flex items-baseline gap-2">
        <span class="text-h2 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($plan['harga']) }}</span>
        <span class="text-body-sm text-text-secondary">/ bulan</span>
    </p>
    @if ($plan['deskripsi'])
        <p class="text-body-sm text-text-secondary">{{ $plan['deskripsi'] }}</p>
    @endif

    {{-- Batas fitur. --}}
    <div class="flex flex-col gap-3 border-t border-border-default pt-4">
        <p class="text-caption text-text-muted">Batas fitur</p>
        <ul class="flex flex-col gap-2.5">
            @foreach ($fitur as [$termasuk, $teks])
                <li @class(['flex items-center gap-2 text-body-sm', 'text-text-primary' => $termasuk, 'text-text-muted' => ! $termasuk])>
                    <x-icon :name="$termasuk ? 'check' : 'minus'" :size="16" class="shrink-0" />
                    {{ $teks }}
                </li>
            @endforeach
        </ul>
    </div>

    <x-action.button variant="secondary" class="w-full" x-data x-on:click="$dispatch('open-modal', 'ubah-paket-{{ $id }}')">Ubah Paket</x-action.button>
</section>
