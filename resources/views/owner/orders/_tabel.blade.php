{{-- T-02 tabel pesanan atau empty state. Data: pesanan (paginator baris), tab, filter, adaPesanan.
     Baris hari ini menampilkan jam saja; baris hari lain menambah tanggal (teks sendiri: rentang tanggal tidak digambar di Figma). --}}
@php
    $kolom = ['Pesanan', 'Meja', 'Item'];
    // Kosong karena pencarian atau filter, bukan karena memang belum ada.
    $disaring = array_filter($filter) !== [];
    // Query untuk tautan di baris (tab dan filter tetap terbawa).
    $bawa = array_filter(['tab' => $tab === 'semua' ? null : $tab] + $filter) + ($pesanan->currentPage() > 1 ? ['page' => $pesanan->currentPage()] : []);
@endphp
<x-data.table caption="Daftar pesanan">
    <x-slot:head>
        {{-- Kolom Item diberi lebar tetap seperenam supaya sisa ruang terbagi rata ke kolom lain, bukan menumpuk di antara Item dan Total. --}}
        @foreach ($kolom as $judul)
            <x-data.table.header-cell :class="$judul === 'Item' ? 'w-1/6' : ''">{{ $judul }}</x-data.table.header-cell>
        @endforeach
        <x-data.table.header-cell variant="number">Total</x-data.table.header-cell>
        @foreach (['Metode', 'Status', 'Terkirim ke POS'] as $judul)
            <x-data.table.header-cell>{{ $judul }}</x-data.table.header-cell>
        @endforeach
        {{-- Kolom chevron tanpa judul. --}}
        <x-data.table.header-cell><span class="sr-only">Buka detail</span></x-data.table.header-cell>
    </x-slot:head>

    @forelse ($pesanan as $p)
        <x-data.table.row :marker="$p['gagal'] ? 'failed' : ($p['baru'] ? 'new' : null)">
            <x-data.table.cell variant="code" :primary="$p['kode_pesanan']" :secondary="$p['waktu']->isToday() ? \App\Support\Format::jam($p['waktu']) : \App\Support\Format::tanggal($p['waktu']).', '.\App\Support\Format::jam($p['waktu'])" />
            <x-data.table.cell>{{ $p['meja'] }}</x-data.table.cell>
            <x-data.table.cell><span class="block max-w-64 truncate" title="{{ $p['ringkasan_item'] }}">{{ $p['ringkasan_item'] }}</span></x-data.table.cell>
            <x-data.table.cell variant="number">{{ \App\Support\Format::rupiah($p['total']) }}</x-data.table.cell>
            <x-data.table.cell>{{ $p['metode'] }}</x-data.table.cell>
            <x-data.table.cell variant="badge">
                {{-- KT-105: tunai yang gagal terkirim belum dibayar. Badge ini tidak digambar di Figma, teks sendiri. --}}
                {{-- KT-46: lunas tetapi dibatalkan kasir (teks sendiri). --}}
                @if ($p['ditolak'])
                    <x-feedback.badge color="error">Dibatalkan</x-feedback.badge>
                @elseif ($p['lunas'])
                    <x-feedback.badge :color="$p['status']->color()">{{ $p['status']->label() }}</x-feedback.badge>
                @else
                    <x-feedback.badge color="warning">Belum dibayar</x-feedback.badge>
                @endif
            </x-data.table.cell>
            @if ($p['sinkron'] === \App\Enums\PosSyncStatus::Berhasil)
                <x-data.table.cell variant="pos-success" />
            @elseif ($p['sinkron'] === \App\Enums\PosSyncStatus::Gagal)
                <x-data.table.cell variant="pos-failed" />
            @elseif ($p['sinkron'] === \App\Enums\PosSyncStatus::Mengirim)
                <x-data.table.cell variant="pos-sending" />
            @else
                <x-data.table.cell class="text-text-muted">-</x-data.table.cell>
            @endif
            <x-data.table.cell variant="icon-actions">
                {{-- Satu klik langsung membuka panel detail T-03; Kirim ulang ke POS untuk baris Gagal ada di dalam panel. --}}
                <x-action.icon-button icon="chevron-right" variant="ghost" :label="'Lihat detail '.$p['kode_pesanan']" :href="route('orders.show', ['pesanan' => $p['id_pesanan']] + $bawa)" />
            </x-data.table.cell>
        </x-data.table.row>
    @empty
        <tr>
            <td colspan="8">
                @if ($disaring)
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <x-feedback.empty-state placement="card" icon="search" title="Tidak ada pesanan yang cocok" description="Coba kata lain atau ubah filter.">
                        <x-slot:action>
                            <x-action.button variant="secondary" :href="route('orders.index', array_filter(['tab' => $tab === 'semua' ? null : $tab]))">Hapus filter</x-action.button>
                        </x-slot:action>
                    </x-feedback.empty-state>
                @elseif ($tab === 'gagal')
                    <x-feedback.empty-state placement="card" icon="circle-check" title="Tidak ada pesanan gagal terkirim" description="Semua pesanan sudah diterima POS Pawoon." />
                @elseif (! $adaPesanan)
                    <x-feedback.empty-state placement="card" icon="receipt" title="Belum ada pesanan" description="Pesanan dari QR meja akan muncul di sini secara langsung. Pastikan QR sudah terpasang di setiap meja." />
                @else
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <x-feedback.empty-state placement="card" icon="receipt" :title="$tab === 'aktif' ? 'Tidak ada pesanan aktif' : 'Belum ada pesanan selesai'" description="Pesanan akan muncul di sini saat statusnya sesuai." />
                @endif
            </td>
        </tr>
    @endforelse

    <x-slot:footer>
        <x-navigation.pagination :paginator="$pesanan" label="pesanan" />
    </x-slot:footer>
</x-data.table>
