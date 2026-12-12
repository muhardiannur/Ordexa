{{-- S-01 Ringkasan Penggunaan: empat KPI platform, grafik pesanan per hari, daftar tenant yang perlu dicek, pendaftaran terbaru. --}}
@extends('layouts.dashboard')

@section('title', 'Ringkasan Penggunaan')
@section('subtitle', 'Pantau tenant dan pesanan di seluruh platform.')

@php
    use App\Support\Format;

    // Keterangan perbandingan KPI dengan bulan lalu ("Naik 8% dari September").
    $banding = function (int $kini, int $lalu, string $kosong, string $satuan) use ($namaBulanLalu): string {
        return match (true) {
            $kini === 0 && $lalu === 0 => $kosong,
            $lalu === 0 => 'Belum ada pembanding', // teks sendiri: tidak ada di Figma
            $kini === $lalu => 'Sama dengan '.$namaBulanLalu, // teks sendiri: tidak ada di Figma
            default => ($kini > $lalu ? 'Naik ' : 'Turun ').abs((int) round(($kini - $lalu) / $lalu * 100)).'% dari '.$namaBulanLalu,
        };
    };

    // Arah perubahan untuk warna keterangan: naik hijau, turun merah.
    $tren = fn (int $kini, int $lalu): ?string => $lalu === 0 || $kini === $lalu ? null : ($kini > $lalu ? 'naik' : 'turun');

    // Selisih tenant baru: "+1 dari September".
    $selisihBaru = $kpi['tenant_baru'] - $kpi['tenant_baru_lalu'];
    $metaBaru = $kosong
        ? $namaBulan
        : ($selisihBaru === 0 ? 'Sama dengan '.$namaBulanLalu : ($selisihBaru > 0 ? '+' : '-').abs($selisihBaru).' dari '.$namaBulanLalu);

    // Batang grafik: satu per hari; hari ini disorot hanya di bulan berjalan.
    $batang = collect($pesananPerHari)->map(fn ($jumlah, $tanggal) => [
        'label' => (string) \Illuminate\Support\Carbon::parse($tanggal)->day,
        // Tooltip memuat hari dan tanggal lengkap, karena label sumbu hanya tanggal.
        'detail' => \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, ').Format::tanggal(\Illuminate\Support\Carbon::parse($tanggal)),
        'value' => $jumlah,
        'current' => $tanggal === now()->toDateString(),
    ])->values()->all();
    $adaPesanan = array_sum($pesananPerHari) > 0;

    // Alasan tenant perlu dicek, ditulis sebagai satu kalimat.
    $alasan = function (array $t): string {
        $hari = $t['tanggal'] ? (int) today()->diffInDays($t['tanggal'], false) : null;

        return match ($t['alasan']) {
            'ditangguhkan' => 'Ditangguhkan', // teks sendiri: tanggal "sejak" belum dicatat sistem
            'masa_tenggang' => 'Masa Tenggang · berakhir '.Format::tanggal($t['tanggal']), // teks sendiri: tidak ada di Figma
            default => 'Langganan berakhir '.Format::tanggal($t['tanggal']).' ('.$hari.' hari lagi)',
        };
    };
@endphp

{{-- Pilihan bulan di kanan judul; TBD: tidak ada komponen pemilih bulan di Design System, memakai input bulan bawaan browser. --}}
@section('actions')
    <form method="GET" action="{{ route('admin.dashboard') }}" x-data x-on:change="$el.requestSubmit()" class="w-44">
        <x-form.input name="bulan" type="month" size="40" :value="$bulan" :max="$bulanIni" aria-label="Pilih bulan" />
    </form>
@endsection

@section('content')
    {{-- Empat KPI; Tenant aktif selalu kondisi terkini, sisanya mengikuti bulan terpilih. --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-data.kpi label="Tenant aktif" :value="Format::angka($kpi['tenant_aktif'])" :meta="$kosong ? 'Belum ada tenant terdaftar' : 'dari '.Format::angka($kpi['terdaftar']).' tenant terdaftar'" />
        <x-data.kpi label="Tenant baru" :value="Format::angka($kpi['tenant_baru'])" :meta="$metaBaru" :trend="$kosong || $selisihBaru === 0 ? null : ($selisihBaru > 0 ? 'tambah' : 'kurang')" />
        <x-data.kpi label="Pendapatan langganan" :value="Format::rupiah($kpi['pendapatan_langganan'])" :meta="$banding($kpi['pendapatan_langganan'], $kpi['pendapatan_langganan_lalu'], 'Belum ada pembayaran', 'pembayaran')" :trend="$tren($kpi['pendapatan_langganan'], $kpi['pendapatan_langganan_lalu'])" />
        <x-data.kpi label="Pesanan" :value="Format::angka($kpi['pesanan'])" :meta="$banding($kpi['pesanan'], $kpi['pesanan_lalu'], 'Belum ada pesanan', 'pesanan')" :trend="$tren($kpi['pesanan'], $kpi['pesanan_lalu'])" />
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Grafik pesanan per hari seluruh tenant. --}}
        <x-data.card title="Pesanan per hari" :subtitle="'Seluruh tenant · '.$namaBulan" class="lg:col-span-2">
            @if ($adaPesanan)
                <x-data.bar-chart :items="$batang" label="Pesanan per hari" format="number" unit="pesanan" :label-every="7" />
            @else
                <div class="flex h-64 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-border-strong px-6 text-center">
                    <p class="text-label text-text-primary">{{ $bulan === $bulanIni ? 'Belum ada pesanan bulan ini' : 'Belum ada pesanan pada '.$namaBulan }}</p>
                    <p class="text-caption text-text-muted">Grafik muncul setelah tenant menerima pesanan pertama.</p>
                </div>
            @endif
        </x-data.card>

        {{-- Tenant yang ditangguhkan atau langganannya akan berakhir, maksimal 4. --}}
        <x-data.card title="Daftar tenant" :link-href="route('admin.tenants.index')" :kosong="count($perluPerhatian) === 0">
            {{-- Daftar item dirapatkan (jarak 12) dari jarak bawaan kartu. --}}
            @if (count($perluPerhatian) > 0)
                <div class="flex flex-col gap-3">
                    @foreach ($perluPerhatian as $t)
                        <x-super-admin.tenant-attention-item :href="route('admin.tenants.show', $t['id_tenant'])" :name="$t['nama']" :reason="$alasan($t)" />
                    @endforeach
                </div>
            @else
                <x-feedback.empty-state placement="card" icon="building-2" title="Tidak ada yang perlu dicek" description="Tenant yang ditangguhkan atau langganannya akan berakhir muncul di sini." />
            @endif
        </x-data.card>
    </div>

    {{-- Empat pendaftaran tenant terbaru. --}}
    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-h4 text-text-primary">Pendaftaran terbaru</h2>
            <x-action.link :href="route('admin.tenants.index')" :chevron="true" tone="neutral">Lihat semua</x-action.link>
        </div>
        <x-data.table caption="Pendaftaran terbaru">
            <x-slot:head>
                <x-data.table.header-cell>Tenant</x-data.table.header-cell>
                <x-data.table.header-cell>Paket</x-data.table.header-cell>
                <x-data.table.header-cell>Terdaftar</x-data.table.header-cell>
                <x-data.table.header-cell>Status</x-data.table.header-cell>
            </x-slot:head>
            @forelse ($terbaru as $t)
                <x-data.table.row>
                    <x-data.table.cell><a href="{{ route('admin.tenants.show', $t['id_tenant']) }}" class="rounded-sm text-label hover:underline">{{ $t['nama'] }}</a></x-data.table.cell>
                    <x-data.table.cell>{{ $t['paket'] ?? '-' }}</x-data.table.cell>
                    <x-data.table.cell class="tabular-nums">{{ Format::tanggal($t['terdaftar']) }}</x-data.table.cell>
                    <x-data.table.cell variant="badge"><x-feedback.badge :color="$t['status']->color()">{{ $t['status']->label() }}</x-feedback.badge></x-data.table.cell>
                </x-data.table.row>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-10 text-center text-body-sm text-text-secondary">Belum ada tenant terdaftar.</td>
                </tr>
            @endforelse
        </x-data.table>
    </section>
@endsection
