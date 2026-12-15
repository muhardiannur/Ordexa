{{--
    T-02 Pesanan Masuk. owner/orders/detail (T-03) meng-extend halaman ini dan mengisi section "laci".

    Data: pesanan (paginator baris), tab, tabs (kunci => label, jumlah), filter (q, meja, pos, dari, sampai), daftarMeja,
    koneksiGagal, bannerGagal (banner B-03 atau null), adaPesanan.
    Halaman ini juga memuat fungsi bekas T-10 Riwayat Pesanan: rentang tanggal.
    Banner, tab, dan tabel diganti otomatis dari JSON pembaruan (KT-52); toolbar tidak ikut diganti.
--}}
@extends('layouts.dashboard')

@section('title', 'Pesanan')
@section('subtitle', 'Pantau pesanan yang masuk. Pesanan dikelola oleh kasir.')

@section('content')
    {{-- Pembaruan otomatis: data baru masuk ke halaman yang sedang dibuka, tanpa pindah halaman sendiri. TBD: KT-52 interval 10 detik. --}}
    <div
        x-data="{
            url: @js(route('orders.updates')),
            jeda: 10000,
            sibuk: false,
            init() {
                setInterval(() => this.muat(), this.jeda);
            },
            // Lewati bila tab tersembunyi, menu atau panel sedang terbuka, atau pengguna sedang mengisi pencarian.
            bolehMuat() {
                const aktif = document.activeElement;
                const mengisi = aktif && ['INPUT', 'SELECT', 'TEXTAREA'].includes(aktif.tagName);
                return ! document.hidden && ! this.sibuk && ! mengisi && ! document.querySelector(':popover-open, dialog[open]');
            },
            async muat() {
                if (! this.bolehMuat()) return;
                this.sibuk = true;
                try {
                    const res = await fetch(this.url + window.location.search, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (! res.ok) return;
                    const data = await res.json();
                    // Bila pengguna mulai berinteraksi selama menunggu, jangan ganti isi.
                    if (! this.bolehMuat() && document.querySelector(':popover-open, dialog[open]')) return;
                    this.$refs.banner.innerHTML = data.html.banner;
                    this.$refs.tab.innerHTML = data.html.tab;
                    this.$refs.tabel.innerHTML = data.html.tabel;
                } catch (e) {
                    // Jaringan putus: coba lagi pada giliran berikutnya.
                } finally {
                    this.sibuk = false;
                }
            },
        }"
        class="flex flex-col gap-6"
    >
        {{-- Banner B-03 dan tab. --}}
        <div x-ref="banner" data-hasil-cari="banner" class="flex flex-col gap-3 empty:hidden">@include('owner.orders._banner')</div>
        <div x-ref="tab" data-hasil-cari="tab">@include('owner.orders._tab')</div>

        {{-- Pencarian kode pesanan, filter meja, status POS, dan rentang tanggal. Memilih filter langsung memuat ulang. --}}
        <form method="GET" action="{{ route('orders.index') }}" x-data x-on:change="$el.requestSubmit()" class="flex flex-wrap items-center gap-3">
            @if ($tab !== 'semua')
                <input type="hidden" name="tab" value="{{ $tab }}">
            @endif
            <x-form.search-input name="q" placeholder="Cari kode pesanan" :value="$filter['q']" live />
            <div class="w-40">
                <x-form.select name="meja" variant="plain" label="Meja" placeholder="Semua meja" :options="$daftarMeja->combine($daftarMeja)->all()" :selected="$filter['meja']" />
            </div>
            <div class="w-50">
                <x-form.select name="pos" variant="plain" label="Status POS" placeholder="Semua status POS" :options="['berhasil' => 'Berhasil', 'gagal' => 'Gagal']" :selected="$filter['pos']" />
            </div>
            <div class="w-40">
                {{-- Dari tidak boleh melewati Sampai, dan sebaliknya (kalender menonaktifkan tanggal yang tidak valid). --}}
                <x-form.input name="dari" type="date" size="40" :value="$filter['dari']" :max="$filter['sampai'] ?: null" :display="$filter['dari'] ? \App\Support\Format::tanggal($filter['dari']) : null" aria-label="Dari tanggal" placeholder="Dari tanggal" />
            </div>
            <span class="text-body-sm text-text-muted" aria-hidden="true">-</span>
            <div class="w-40">
                <x-form.input name="sampai" type="date" size="40" :value="$filter['sampai']" :min="$filter['dari'] ?: null" :display="$filter['sampai'] ? \App\Support\Format::tanggal($filter['sampai']) : null" aria-label="Sampai tanggal" placeholder="Sampai tanggal" />
            </div>
            <button type="submit" class="sr-only">Cari</button>
        </form>

        <div x-ref="tabel" data-hasil-cari="tabel">@include('owner.orders._tabel')</div>
    </div>

    @yield('laci')
@endsection
