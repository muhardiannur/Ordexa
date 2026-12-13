{{--
    T-03 Detail Pesanan, panel samping hanya baca di atas T-02.

    Data tambahan di luar data T-02: detail (baris pesanan + email, catatan, id_pesanan_pos, items), tutup (URL daftar).
--}}
{{-- Halaman di belakang panel: daftar T-02. --}}
@extends('owner.orders.index')

@section('laci')
    @php
        $d = $detail;
        // Nomor meja tampil tanpa kata "Meja", karena labelnya sudah "Meja".
        $nomorMeja = \Illuminate\Support\Str::after($d['meja'], 'Meja ');
        // Metode dan status bayar dipisah jadi dua baris: Pembayaran (QRIS atau Tunai) dan Status (Lunas atau Belum dibayar).
        // Yang dibatalkan kasir tidak ditulis Lunas, supaya tidak bertabrakan dengan badge Dibatalkan (KT-46).
        $statusBayar = $d['ditolak'] ? 'Dibatalkan kasir' : ($d['lunas'] ? 'Lunas' : 'Belum dibayar');
        $pos = match ($d['sinkron']) {
            \App\Enums\PosSyncStatus::Berhasil => 'Berhasil',
            \App\Enums\PosSyncStatus::Gagal => 'Gagal',
            \App\Enums\PosSyncStatus::Mengirim => 'Mengirim…',
            default => '-',
        };
    @endphp

    <x-overlay.side-panel name="detail-pesanan" :title="$d['kode_pesanan']" variant="detail" :show="true" :close-href="$tutup">
        {{-- Status pesanan di samping kode. Tunai yang belum dibayar memakai badge Belum dibayar (KT-105, teks sendiri). --}}
        <x-slot:badge>
            {{-- KT-46: lunas tetapi dibatalkan kasir. --}}
            @if ($d['ditolak'])
                <x-feedback.badge color="error">Dibatalkan</x-feedback.badge>
            @elseif ($d['lunas'])
                <x-feedback.badge :color="$d['status']->color()">{{ $d['status']->label() }}</x-feedback.badge>
            @else
                <x-feedback.badge color="warning">Belum dibayar</x-feedback.badge>
            @endif
        </x-slot:badge>

        <div class="flex flex-col gap-5">
            {{-- KT-46: apa yang harus dilakukan Owner bila kasir membatalkan pesanan yang sudah dibayar (teks sendiri). --}}
            @if ($d['ditolak'])
                <x-feedback.alert color="error" :title="'Kembalikan '.\App\Support\Format::rupiah($d['total']).' ke pelanggan'">Pelanggan sudah membayar lewat {{ $d['metode'] }}. Pengembalian dilakukan manual.</x-feedback.alert>
            @endif

            {{-- Data pesanan, hanya dibaca. --}}
            <div class="flex flex-col">
                <x-data.info-row label="Meja" :value="$nomorMeja" />
                <x-data.info-row label="Waktu pesan" :value="\App\Support\Format::tanggal($d['waktu']).', '.\App\Support\Format::jam($d['waktu'])" />
                <x-data.info-row label="Email pelanggan" :value="$d['email']" />
                <x-data.info-row label="Pembayaran" :value="$d['metode']" />
                <x-data.info-row label="Status" :value="$statusBayar" />
                <x-data.info-row label="Terkirim ke POS" :value="$pos" />
            </div>

            {{-- Baris Gagal Terkirim boleh dikirim ulang. Tombol ini tidak digambar di Figma, teks sendiri. --}}
            @if ($d['gagal'])
                <form method="POST" action="{{ route('orders.resend', ['pesanan' => $d['id_pesanan']]) }}">
                    @csrf
                    <x-action.button variant="secondary" type="submit" icon="refresh-cw">Kirim ulang ke POS</x-action.button>
                </form>
            @endif

            {{-- Item, opsi, dan catatan item. --}}
            <section class="flex flex-col gap-3 border-t border-border-default pt-5">
                <h3 class="text-body-sm-strong text-text-primary">Item pesanan</h3>
                @foreach ($d['items'] as $i)
                    @php
                        $opsi = implode(' · ', array_column($i->opsi_terpilih ?? [], 'nama_opsi'));
                    @endphp
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                            <p class="text-body-sm text-text-primary">{{ $i->jumlah }}× {{ $i->nama_menu }}</p>
                            @if ($opsi !== '')
                                <p class="text-caption text-text-muted">{{ $opsi }}</p>
                            @endif
                            @if ($i->catatan_item)
                                <p class="text-caption break-words text-text-muted">Catatan: {{ $i->catatan_item }}</p>
                            @endif
                        </div>
                        <p class="text-body-sm text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($i->harga_satuan * $i->jumlah) }}</p>
                    </div>
                @endforeach
                @if ($d['catatan'])
                    <p class="text-caption break-words text-text-muted">Catatan: {{ $d['catatan'] }}</p>
                @endif
            </section>

            <div class="flex items-center justify-between gap-3 border-t border-border-default pt-5">
                <p class="text-body-sm-strong text-text-primary">Total</p>
                <p class="text-h4 text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($d['total']) }}</p>
            </div>
        </div>
    </x-overlay.side-panel>
@endsection
