{{--
    DS/11 Kartu Struk (C-09). struk: hasil App\Support\StrukPesanan::data.
    badge dan badge-color: status di bawah nama usaha.
--}}
@props([
    'struk',
    'logo' => null,
    'badge' => null,
    'badgeColor' => 'success',
])

<article {{ $attributes->class('flex w-full flex-col gap-5 rounded-lg border border-border-default bg-bg-surface p-5') }}>
    {{-- Identitas usaha dan status. --}}
    <header class="flex flex-col items-center gap-2 text-center">
        <x-data.avatar variant="logo" :size="48" :name="$struk['nama_usaha']" :src="$logo" />
        <h2 class="text-h3 text-text-primary">{{ $struk['nama_usaha'] }}</h2>
        @if ($struk['alamat'])
            <p class="text-caption text-text-muted">{{ $struk['alamat'] }}</p>
        @endif
        @if ($badge)
            <x-feedback.badge :color="$badgeColor">{{ $badge }}</x-feedback.badge>
        @endif
    </header>

    {{-- Keterangan transaksi. --}}
    <div class="flex flex-col gap-3 border-t border-dashed border-border-strong pt-5">
        <x-data.info-row label="Kode" class="py-0!"><span class="text-mono">{{ $struk['kode_pesanan'] }}</span></x-data.info-row>
        <x-data.info-row label="Meja" :value="$struk['meja']" class="py-0!" />
        <x-data.info-row label="Waktu" :value="\App\Support\Format::tanggal($struk['waktu']).', '.\App\Support\Format::jam($struk['waktu'])" class="py-0!" />
        <x-data.info-row label="Metode" :value="$struk['metode']" class="py-0!" />
        <x-data.info-row label="Status bayar" :value="$struk['status_bayar']" class="py-0!" />
    </div>

    {{-- Item beserta pilihan dan catatannya. --}}
    <ul class="flex flex-col gap-3 border-t border-dashed border-border-strong pt-5">
        @foreach ($struk['items'] as $item)
            <li class="flex flex-col gap-1">
                <span class="flex items-start justify-between gap-3">
                    <span class="min-w-0 text-body-sm break-words text-text-primary">{{ $item['jumlah'] }}× {{ $item['nama_menu'] }}</span>
                    <span class="text-label text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($item['subtotal']) }}</span>
                </span>
                @if ($item['opsi'])
                    <span class="text-caption text-text-muted">{{ $item['opsi'] }}</span>
                @endif
                @if ($item['catatan'])
                    <span class="text-caption break-words text-text-muted">Catatan: {{ $item['catatan'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="flex items-center justify-between gap-3 border-t border-dashed border-border-strong pt-5">
        <span class="text-body-sm-strong text-text-primary">Total</span>
        <span class="text-h3 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($struk['total']) }}</span>
    </div>
</article>
