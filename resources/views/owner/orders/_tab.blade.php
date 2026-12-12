{{-- T-02 tab Semua, Aktif, Gagal Terkirim, Selesai dengan jumlahnya. Pindah tab kembali ke halaman 1 dan membawa pencarian serta filter. --}}
<x-navigation.tabs label="Status pesanan">
    @foreach ($tabs as $kunci => $t)
        <x-navigation.tabs.item :href="route('orders.index', array_filter($filter) + ($kunci === 'semua' ? [] : ['tab' => $kunci]))" :active="$tab === $kunci" :count="$t['jumlah']">{{ $t['label'] }}</x-navigation.tabs.item>
    @endforeach
</x-navigation.tabs>
