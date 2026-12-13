{{-- T-01 Ringkasan: Perlu tindakan, empat KPI, pesanan terbaru, menu terlaris, grafik pendapatan, status sistem. --}}
@extends('layouts.dashboard')

@section('title', 'Ringkasan')
{{-- Tanggal dalam bahasa Indonesia, mis. "Jumat 6 Nov 2026" (Figma T-01). --}}
@section('subtitle', 'Kondisi '.$namaUsaha.' hari ini, '.now()->locale('id')->isoFormat('dddd').' '.\App\Support\Format::tanggal(now()).'.')

{{-- Filter periode di kanan atas (Figma "Filter/Periode"); memilih langsung memuat ulang. --}}
@section('actions')
    <form method="GET" action="{{ route('dashboard') }}" x-data x-on:change="$el.requestSubmit()" class="w-45">
        <x-form.select name="periode" variant="plain" label="Periode" :options="$pilihanPeriode" :selected="$periode" />
    </form>
@endsection

@php
    // Nilai bantu tampilan; semua angka sudah dihitung controller.
    $kosong = $kpi['pesanan'] === 0;
    $pos = $statusSistem['pos'];
    $langganan = $statusSistem['langganan'];
    $tanggalBerakhir = $langganan && $langganan['tanggal_berakhir'] ? \App\Support\Format::tanggal($langganan['tanggal_berakhir']) : null;

    $coba = (bool) ($langganan['masa_coba'] ?? false);

    // Teks dan label tautan tiap kondisi Perlu tindakan (Figma, docs 2.2).
    $teksTindakan = [
        'pesanan_gagal' => fn ($i) => $i['jumlah'].' pesanan gagal terkirim ke POS. Kirim ulang atau input manual di kasir agar tidak terlewat dapur.',
        'pos_terputus' => fn ($i) => 'POS Pawoon belum terhubung. Pesanan yang masuk tidak bisa diteruskan ke kasir.',
        'menu_tanpa_produk' => fn ($i) => $i['jumlah'].' menu Ordexa belum punya produk POS. Menu ini belum tampil ke pelanggan sampai terhubung.',
        // teks sendiri: tidak ada di Figma
        'langganan_akan_berakhir' => fn ($i) => $coba ? 'Masa coba gratis berakhir '.$tanggalBerakhir.'. Pilih paket supaya pemesanan tetap aktif.' : 'Langgananmu berakhir '.$tanggalBerakhir.'. Perpanjang supaya pemesanan tetap aktif.',
        'langganan_tenggang' => fn ($i) => 'Langgananmu sudah berakhir pada '.$tanggalBerakhir.' dan masuk Masa Tenggang. Perpanjang supaya akses dasbor tidak dibatasi.',
    ];
    $labelTindakan = [
        'pesanan_gagal' => 'Lihat pesanan',
        'pos_terputus' => 'Hubungkan POS',
        'menu_tanpa_produk' => 'Petakan menu',
        'langganan_akan_berakhir' => $coba ? 'Pilih paket' : 'Perpanjang',
        'langganan_tenggang' => $coba ? 'Pilih paket' : 'Perpanjang',
    ];

    // Keterangan di bawah angka KPI pendapatan.
    // Kata periode untuk judul KPI dan pembanding; teks selain "hari ini" tidak digambar di Figma.
    $kata = ['hari' => 'hari ini', 'kemarin' => 'kemarin', '7hari' => '7 hari terakhir', '30hari' => '30 hari terakhir'][$periode];
    $pembanding = ['hari' => 'kemarin', 'kemarin' => 'hari sebelumnya', '7hari' => '7 hari sebelumnya', '30hari' => '30 hari sebelumnya'][$periode];
    $banding = $kpi['banding_kemarin'];
    $metaPendapatan = match (true) {
        $kosong => 'Belum ada transaksi',
        $banding === null => 'Belum ada pembanding', // teks sendiri: tidak ada di Figma
        $banding > 0 => 'Naik '.$banding.'% dari '.$pembanding,
        $banding < 0 => 'Turun '.abs($banding).'% dari '.$pembanding,
        default => 'Sama dengan '.$pembanding, // teks sendiri: tidak ada di Figma
    };
    // Warna keterangan: hijau bila naik, merah bila turun.
    $trenPendapatan = $kosong || $banding === null ? null : ($banding > 0 ? 'naik' : ($banding < 0 ? 'turun' : null));

    // Grafik pendapatan dihitung di controller dan mengikuti periode: per jam (Hari ini, Kemarin) atau per hari (7 dan 30 hari).
    $judulGrafik = $grafik['judul'];
    $adaPendapatan = collect($grafik['items'])->sum('value') > 0;
@endphp

@section('content')
    {{-- Perlu tindakan: maksimal 3 hal, atau "Semua beres" bila tidak ada. --}}
    <x-owner.action-block :count="count($perluTindakan)">
        @foreach ($perluTindakan as $item)
            {{-- Langganan hampir atau sudah berakhir berwarna error, sisanya warning. --}}
            <x-owner.action-item :href="$item['tautan']" :action-label="$labelTindakan[$item['kunci']]" :tone="str_starts_with($item['kunci'], 'langganan_') ? 'error' : 'warning'">{{ $teksTindakan[$item['kunci']]($item) }}</x-owner.action-item>
        @endforeach
    </x-owner.action-block>

    {{-- Empat KPI hari ini, hanya dari pesanan lunas. --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-data.kpi :label="'Pendapatan '.$kata" :value="\App\Support\Format::rupiah($kpi['pendapatan'])" :meta="$metaPendapatan" :trend="$trenPendapatan" />
        <x-data.kpi :label="'Pesanan '.$kata" :value="\App\Support\Format::angka($kpi['pesanan'])" :meta="$kosong ? 'Belum ada pesanan' : 'Hanya pesanan lunas'" />
        <x-data.kpi label="Rata-rata per pesanan" :value="\App\Support\Format::rupiah($kpi['rata_rata'])" :meta="$kosong ? '-' : 'Dari '.$kpi['pesanan'].' pesanan'" />
        <x-data.kpi
            label="Terkirim ke POS"
            :value="$kosong ? '-' : $kpi['terkirim'].' / '.$kpi['dari_total']"
            :meta="$kosong ? 'Belum ada pesanan' : ($kpi['gagal'] > 0 ? $kpi['gagal'].' gagal terkirim' : 'Semua terkirim ke POS')"
        />
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Pesanan terbaru: lima pesanan lunas terakhir pada periode terpilih, dengan badge status pesanan seperti T-02. --}}
        <x-data.card title="Pesanan terbaru" :link-href="route('orders.index')" link-label="Lihat semua pesanan" :kosong="count($pesananTerbaru) === 0" class="lg:col-span-2">
            @forelse ($pesananTerbaru as $p)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-border-default pt-3 first:border-t-0 first:pt-0">
                    {{-- Tiap kolom berbagi lebar sama (flex-1) supaya baris mengisi kartu; badge di ujung kanan. --}}
                    <span class="min-w-24 flex-1 text-mono text-text-primary">{{ $p['kode_pesanan'] }}</span>
                    <span class="min-w-16 flex-1 text-body-sm text-text-primary">{{ $p['meja'] }}</span>
                    <span class="min-w-24 flex-1 text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($p['total']) }}</span>
                    <span class="min-w-14 flex-1 text-body-sm text-text-primary">{{ $p['metode'] }}</span>
                    <span class="min-w-12 flex-1 text-caption text-text-secondary tabular-nums">{{ \App\Support\Format::jam($p['waktu']) }}</span>
                    {{-- Badge status, sama dengan T-02. Lebarnya tetap supaya kolom lain sejajar antar baris. --}}
                    <span class="flex w-32 justify-end">
                        <x-feedback.badge :color="$p['status']->color()">{{ $p['status']->label() }}</x-feedback.badge>
                    </span>
                </div>
            @empty
                <x-feedback.empty-state placement="card" {{-- Selain "hari ini", judul kosong mengikuti periode (teks sendiri). --}}
                :title="'Belum ada pesanan '.$kata" description="Pesanan dari QR meja akan muncul di sini secara langsung." />
            @endforelse
        </x-data.card>

        {{-- Menu terlaris hari ini, dengan catatan menu yang sedang habis. --}}
        <x-data.card :title="'Menu terlaris '.$kata" :kosong="count($menuTerlaris) === 0 && $menuHabis === 0">
            @forelse ($menuTerlaris as $m)
                <div class="flex items-center gap-3">
                    <span class="w-5 text-body-sm-strong text-text-muted tabular-nums">{{ $loop->iteration }}.</span>
                    <span class="min-w-0 flex-1 truncate text-body-sm text-text-primary">{{ $m['nama'] }}</span>
                    <span class="shrink-0 text-label text-text-primary tabular-nums">{{ \App\Support\Format::angka($m['jumlah']) }} terjual</span>
                </div>
            @empty
                <x-feedback.empty-state placement="card" title="Belum ada penjualan" description="Menu terlaris muncul setelah ada pesanan." />
            @endforelse

            @if ($menuHabis > 0)
                <div class="flex items-center justify-between gap-3 border-t border-border-default pt-4">
                    <p class="text-body-sm text-text-primary">{{ $menuHabis }} menu sedang habis</p>
                    <x-action.link :href="route('menu.index')" :chevron="true" tone="neutral">Kelola menu</x-action.link>
                </div>
            @endif
        </x-data.card>

        {{-- Grafik pendapatan mengikuti periode: per jam atau per hari; jam atau hari berjalan disorot. --}}
        <x-data.card :title="$judulGrafik" class="lg:col-span-2">
            @if ($adaPendapatan)
                <x-data.bar-chart :items="$grafik['items']" :label="$judulGrafik" :label-every="$grafik['tiap']" />
            @else
                <div class="flex min-h-48 flex-1 items-center justify-center rounded-lg border border-dashed border-border-strong">
                    <p class="text-body-sm text-text-secondary">{{ $grafik['kosong'] }}</p>
                </div>
            @endif
        </x-data.card>

        {{-- Status sistem: POS Pawoon dan langganan beserta pemakaian paket. --}}
        <x-data.card title="Status sistem">
            @php
                $terhubung = $pos['status'] === 'terhubung';
                // Label koneksi POS; selain "terhubung" memakai teks sendiri.
                $labelPos = match ($pos['status']) {
                    'terhubung' => 'POS Pawoon terhubung',
                    'gagal' => 'Koneksi Pawoon bermasalah', // teks sendiri: tidak ada di Figma
                    'nonaktif' => 'Pawoon nonaktif', // teks sendiri: tidak ada di Figma
                    default => 'Pawoon belum terhubung',
                };
            @endphp
            <div class="flex flex-col gap-1">
                <div class="flex items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-body-sm-strong text-text-primary">
                        {{-- Titik status: hijau bila terhubung, merah bila tidak. --}}
                        <span @class(['size-2 shrink-0 rounded-full', 'bg-success-main' => $terhubung, 'bg-error-main' => ! $terhubung])></span>
                        {{ $labelPos }}
                    </p>
                    @if ($terhubung)
                        <x-action.link :href="route('pos.index')" :chevron="true" tone="neutral">Pengaturan</x-action.link>
                    @endif
                </div>
                <x-data.info-row label="Sinkron terakhir" :value="$pos['terakhir_sinkron'] ? \App\Support\Format::jam($pos['terakhir_sinkron']).' WIB' : '-'" />
                <x-data.info-row label="Terkirim hari ini" :value="$pos['pesanan_hari_ini'] === 0 ? '0' : $pos['terkirim_hari_ini'].' dari '.$pos['pesanan_hari_ini']" />
                @unless ($terhubung)
                    <x-action.button :href="route('pos.index')" variant="secondary" class="w-full">Hubungkan POS</x-action.button>
                @endunless
            </div>

            @if ($langganan)
                <div class="flex flex-col gap-1 border-t border-border-default pt-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-body-sm-strong text-text-primary">{{ $coba ? 'Masa coba gratis' : 'Langganan '.$langganan['paket'] }} · {{ \App\Enums\SubscriptionStatus::from($langganan['status'])->label() }}</p>
                        <x-action.link :href="route('subscription.index')" :chevron="true" tone="neutral">Kelola</x-action.link>
                    </div>
                    <x-data.info-row label="Berakhir" :value="$tanggalBerakhir ?? '-'" />
                    <x-data.info-row
                        label="Pemakaian"
                        :value="$langganan['menu']['dipakai'].($langganan['menu']['maks'] ? '/'.$langganan['menu']['maks'] : '').' menu · '.$langganan['meja']['dipakai'].($langganan['meja']['maks'] ? '/'.$langganan['meja']['maks'] : '').' meja'"
                    />
                </div>
            @endif
        </x-data.card>
    </div>
@endsection
