{{-- S-03 Detail Tenant: profil usaha, langganan (baca saja), statistik, riwayat langganan, dan aksi status. --}}
@extends('layouts.dashboard')

@php
    use App\Enums\TenantStatus;
    use App\Support\Format;

    $status = $tenant['status'];
    $id = $tenant['id_tenant'];
    $catatan = filled($tenant['catatan']) ? ' · Alasan: '.\Illuminate\Support\Str::lcfirst(rtrim($tenant['catatan'], '.')) : '';
    // Baris keterangan di bawah nama; tanggal perubahan status belum dicatat sistem, jadi hanya alasannya. TBD: tenant.md 7
    $keterangan = match ($status) {
        TenantStatus::Ditangguhkan => 'Ditangguhkan'.$catatan,
        TenantStatus::Nonaktif => 'Dinonaktifkan'.$catatan,
        default => 'ID TN-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT).' · Terdaftar '.Format::tanggal($tenant['terdaftar']),
    };
@endphp

@section('title', $tenant['nama'])
{{-- Badge status dan keterangan dalam satu baris di bawah nama. --}}
@section('subtitle')
    <span class="inline-flex flex-wrap items-center gap-2">
        <x-feedback.badge :color="$status->color()">{{ $status->label() }}</x-feedback.badge>
        <span class="text-caption text-text-muted">{{ $keterangan }}</span>
    </span>
@endsection

{{-- Jalur kembali ke daftar tenant. --}}
@section('breadcrumb')
    <a href="{{ route('admin.tenants.index') }}" class="inline-flex items-center gap-1 rounded-sm hover:text-text-primary"><x-icon name="chevron-left" :size="16" />Tenant</a>
    <span aria-hidden="true">/</span>
    <span>{{ $tenant['nama'] }}</span>
@endsection

{{-- Tombol aksi sesuai status: Aktif (Tangguhkan, Nonaktifkan), Ditangguhkan atau Nonaktif (Aktifkan Kembali). --}}
@section('actions')
    @if (in_array('tangguhkan', $aksi, true))
        <x-action.button variant="secondary" x-data x-on:click="$dispatch('open-modal', 'tangguhkan-detail')">Tangguhkan</x-action.button>
    @endif
    @if (in_array('nonaktifkan', $aksi, true))
        <x-action.button variant="secondary" x-data x-on:click="$dispatch('open-modal', 'nonaktifkan-detail')">Nonaktifkan</x-action.button>
    @endif
    @if (in_array('aktifkan', $aksi, true))
        <form method="POST" action="{{ route('admin.tenants.status', $id) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="aksi" value="aktifkan">
            <input type="hidden" name="dari" value="detail">
            <x-action.button type="submit" submit-loading>Aktifkan Kembali</x-action.button>
        </form>
    @endif
@endsection

@section('content')
    {{-- Dua kartu: profil usaha dan langganan. --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <x-data.card title="Profil usaha">
            <div class="flex flex-col gap-2">
                <x-data.info-row label="Pemilik" :value="$tenant['owner_nama'] ?? '-'" />
                <x-data.info-row label="Email" :value="$tenant['owner_email'] ?? '-'" />
                <x-data.info-row label="Alamat" :value="$tenant['alamat'] ?: '-'" />
                <x-data.info-row label="Jam buka" :value="$tenant['jam_buka']" />
            </div>
        </x-data.card>
        <x-data.card title="Langganan" :kosong="! $langganan">
            <div class="flex flex-col gap-2">
                @if ($langganan)
                    <x-data.info-row label="Paket" :value="$langganan['paket'].($langganan['masa_coba'] ? ' (masa coba gratis)' : '')" />
                    <x-data.info-row label="Harga" :value="$langganan['masa_coba'] ? 'Rp0' : Format::rupiah($langganan['harga']).' / bulan'" />
                    <x-data.info-row label="Mulai" :value="Format::tanggal($langganan['tanggal_mulai'])" />
                    <x-data.info-row label="Berakhir" :value="$langganan['tanggal_berakhir'] ? Format::tanggal($langganan['tanggal_berakhir']) : '-'" />
                @else
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <p class="text-center text-body-sm text-text-secondary">Belum ada langganan.</p>
                @endif
            </div>
        </x-data.card>
    </div>

    {{-- Tiga angka ringkas tenant. --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <x-data.kpi :label="'Pesanan '.$ringkasanPesanan['nama_bulan']" :value="Format::angka($ringkasanPesanan['bulan_ini'])" class="min-h-24" />
        <x-data.kpi label="Menu aktif" :value="Format::angka($menuAktif)" class="min-h-24" />
        <x-data.kpi label="Meja" :value="Format::angka($jumlahMeja)" class="min-h-24" />
    </div>

    {{-- Riwayat langganan tenant. --}}
    <section class="flex flex-col gap-3">
        <h2 class="text-h4 text-text-primary">Riwayat langganan</h2>
        <x-data.table caption="Riwayat langganan">
            <x-slot:head>
                <x-data.table.header-cell>Periode</x-data.table.header-cell>
                <x-data.table.header-cell>Paket</x-data.table.header-cell>
                <x-data.table.header-cell>Nominal</x-data.table.header-cell>
                <x-data.table.header-cell>Status bayar</x-data.table.header-cell>
                <x-data.table.header-cell>Tanggal bayar</x-data.table.header-cell>
            </x-slot:head>
            @forelse ($riwayat as $r)
                <x-data.table.row>
                    <x-data.table.cell class="tabular-nums">{{ $r['berakhir'] ? Format::periode($r['mulai'], $r['berakhir']) : 'Sejak '.Format::tanggal($r['mulai']) }}</x-data.table.cell>
                    <x-data.table.cell>{{ $r['paket'] ?? '-' }}</x-data.table.cell>
                    <x-data.table.cell class="tabular-nums">{{ Format::rupiah($r['nominal']) }}</x-data.table.cell>
                    <x-data.table.cell variant="badge"><x-feedback.badge :color="$r['dibayar'] ? 'success' : 'neutral'">{{ $r['dibayar'] ? 'Lunas' : ($r['masa_coba'] ? 'Masa coba' : 'Belum dibayar') }}</x-feedback.badge></x-data.table.cell>
                    <x-data.table.cell class="tabular-nums">{{ $r['dibayar'] ? Format::tanggal($r['dibayar']) : '-' }}</x-data.table.cell>
                </x-data.table.row>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-body-sm text-text-secondary">{{-- teks sendiri: tidak ada di Figma --}}Belum ada riwayat langganan.</td>
                </tr>
            @endforelse
        </x-data.table>
    </section>

    {{-- Dialog konfirmasi yang sama dengan S-02; dari=detail mengembalikan ke halaman ini. --}}
    @if (in_array('tangguhkan', $aksi, true))
        <x-overlay.confirm-dialog name="tangguhkan-detail" :title="'Tangguhkan '.$tenant['nama'].'?'" description="Pelanggan akan melihat halaman tutup dan pesanan baru tidak bisa dibuat sampai tenant diaktifkan kembali." confirm-label="Tangguhkan" variant="danger" :action="route('admin.tenants.status', $id)" method="PATCH">
            <input type="hidden" name="aksi" value="tangguhkan">
            <input type="hidden" name="dari" value="detail">
            <x-form.textarea name="alasan" label="Alasan" :maxlength="500" :keep-old="false" placeholder="Pembayaran langganan sedang diverifikasi ulang." />
        </x-overlay.confirm-dialog>
    @endif
    @if (in_array('nonaktifkan', $aksi, true))
        <x-overlay.confirm-dialog name="nonaktifkan-detail" :title="'Nonaktifkan '.$tenant['nama'].'?'" description="Pemilik dan pelanggan tidak bisa memakai tenant ini sampai diaktifkan kembali. Data tenant tetap tersimpan." confirm-label="Nonaktifkan" variant="danger" :action="route('admin.tenants.status', $id)" method="PATCH">
            <input type="hidden" name="aksi" value="nonaktifkan">
            <input type="hidden" name="dari" value="detail">
            <x-form.textarea name="alasan" label="Alasan" :maxlength="500" :keep-old="false" placeholder="Permintaan pemilik usaha untuk berhenti berlangganan." />
        </x-overlay.confirm-dialog>
    @endif
@endsection
