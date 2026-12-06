{{--
    T-14 Pemetaan Menu. Baris = produk Pawoon, pilihan = menu Ordexa.

    Data: produk (paginator: id_produk_pos, nama, sku, kategori, harga, id_menu, status, baru),
    daftarMenu (id_menu, nama, dipakai_oleh), usulan (id_produk_pos => id_menu atau null, belum disimpan),
    pasanganTersimpan (id_produk_pos => id_menu),
    adaProduk, adaMenu, totalProduk, totalMenu, menuTerhubung, terakhirSinkron, posTerhubung,
    baruDiimpor, tersimpan, banners.

    Pilihan yang belum disimpan ditahan di sessionStorage supaya bertahan antarhalaman.
--}}
@extends('layouts.dashboard')

@php
    $setup = \App\Support\SetupAwal::parameter(request());
    $dasar = collect($daftarMenu)->mapWithKeys(fn (array $m): array => [$m['id_menu'] => $m['dipakai_oleh']]);
    $waktuSinkron = $terakhirSinkron
        ? ' · '.\App\Support\Format::tanggal($terakhirSinkron).', '.\App\Support\Format::jam($terakhirSinkron)
        : '';
@endphp

@section('title', 'Pengaturan POS Kasir')
@section('subtitle', 'Hubungkan Ordexa dengan POS Pawoon agar pesanan langsung masuk ke kasir.')

@section('content')
    <x-navigation.tabs label="Pengaturan POS Kasir">
        <x-navigation.tabs.item :href="route('pos.index', $setup)">Koneksi</x-navigation.tabs.item>
        <x-navigation.tabs.item :href="route('pos.mapping', $setup)" active>Pemetaan Menu</x-navigation.tabs.item>
    </x-navigation.tabs>

    @if (! $adaProduk)
        {{-- Belum pernah mengambil produk; selama mengambil, isinya diganti tampilan memuat. --}}
        <div x-data="{ mengimpor: false }" x-on:pageshow.window="mengimpor = false" class="flex flex-col gap-4">
            <p class="text-body-sm text-text-secondary" x-text="mengimpor ? 'Mengambil daftar produk dari Pawoon…' : 'Belum ada produk yang diimpor dari Pawoon.'">Belum ada produk yang diimpor dari Pawoon.</p>

            <div x-show="! mengimpor" class="flex min-h-75 items-center justify-center rounded-lg border border-dashed border-border-strong">
                <x-feedback.empty-state icon="package" title="Impor produk dari POS dulu" description="Ordexa butuh daftar produk Pawoon untuk mencocokkan setiap menu.">
                    <x-slot:action>
                        @if ($posTerhubung)
                            <form method="POST" action="{{ route('pos.mapping.refresh', $setup) }}" x-on:submit="mengimpor = true">
                                @csrf
                                <x-action.button type="submit">Impor Produk dari POS</x-action.button>
                            </form>
                        @else
                            {{-- teks sendiri: tidak ada di Figma --}}
                            <x-action.button :href="route('pos.index', $setup)">Hubungkan POS Kasir</x-action.button>
                        @endif
                    </x-slot:action>
                </x-feedback.empty-state>
            </div>

            <div x-show="mengimpor" x-cloak class="flex min-h-75 flex-col items-center justify-center gap-4 rounded-lg border border-dashed border-border-strong p-6 text-center">
                <x-feedback.spinner :size="32" label="Mengimpor produk" />
                <div class="flex flex-col gap-1">
                    <p class="text-h4 text-text-primary">Mengimpor produk dari Pawoon…</p>
                    <p class="text-body-sm text-text-secondary">Mohon tunggu sebentar dan jangan tutup halaman ini.</p>
                </div>
                <x-action.button disabled>Mengimpor…</x-action.button>
            </div>
        </div>
    @elseif (! $adaMenu)
        {{-- teks sendiri: tidak ada di Figma --}}
        <x-data.card>
            <x-feedback.empty-state icon="utensils" title="Belum ada menu di Ordexa" description="Tambahkan menu dulu, lalu hubungkan ke produk Pawoon.">
                <x-slot:action>
                    @if ($posTerhubung)
                        <x-action.button :href="route('menu.index', ['impor' => 1] + $setup)">Impor dari Pawoon</x-action.button>
                    @endif
                    <x-action.button variant="secondary" :href="route('menu.create', $setup)">Tambah Menu</x-action.button>
                </x-slot:action>
            </x-feedback.empty-state>
        </x-data.card>
    @else
        <div
            x-data="{
                kunci: @js('ordexa.pemetaan.'.auth()->user()->id_tenant),
                dasar: @js((object) $dasar->all()),
                ubah: {},
                hasilCocok: false,

                // Pulihkan pilihan yang belum disimpan, lalu gabungkan hasil Cocokkan Otomatis.
                init() {
                    const usulan = @js((object) $usulan);
                    try {
                        if (@js($tersimpan)) sessionStorage.removeItem(this.kunci);
                        const simpanan = JSON.parse(sessionStorage.getItem(this.kunci) ?? '{}');
                        this.ubah = simpanan.ubah ?? {};
                        this.hasilCocok = simpanan.hasilCocok ?? false;
                    } catch (e) {}
                    for (const [produk, menu] of Object.entries(this.ubah)) {
                        if (menu !== '' && ! (menu in this.dasar)) delete this.ubah[produk];
                    }
                    if (Object.keys(usulan).length > 0) {
                        // Usulan yang sama dengan data tersimpan cukup membuang pilihan sementaranya.
                        const tersimpan = @js((object) $pasanganTersimpan);
                        for (const [produk, menu] of Object.entries(usulan)) this.pilih(produk, String(menu ?? ''), String(tersimpan[produk] ?? ''));
                        this.hasilCocok = true;
                    }
                    this.$watch('ubah', () => this.ingat());
                    this.ingat();
                },
                ingat() {
                    try {
                        sessionStorage.setItem(this.kunci, JSON.stringify({ ubah: this.ubah, hasilCocok: this.hasilCocok && this.jumlahUbah > 0 }));
                    } catch (e) {}
                },

                get jumlahUbah() {
                    return Object.keys(this.ubah).length;
                },
                // Produk yang sedang memegang satu menu, dengan perubahan sementara ikut dihitung.
                pemilik(menu) {
                    const baru = Object.keys(this.ubah).find((p) => this.ubah[p] === String(menu));
                    if (baru !== undefined) return baru;
                    const lama = this.dasar[menu];
                    return lama !== null && ! (lama in this.ubah) ? lama : null;
                },
                get terhubung() {
                    return Object.keys(this.dasar).filter((m) => this.pemilik(m) !== null).length;
                },
                terpakai(menu, produk) {
                    const p = this.pemilik(menu);
                    return p !== null && p !== produk;
                },
                nilai(produk, awal) {
                    return produk in this.ubah ? this.ubah[produk] : awal;
                },
                // Kembali ke nilai semula berarti tidak ada perubahan untuk produk itu.
                pilih(produk, menu, awal) {
                    if (menu === awal) delete this.ubah[produk];
                    else this.ubah[produk] = menu;
                },
                buang() {
                    this.ubah = {};
                    this.hasilCocok = false;
                },
            }"
            class="flex flex-col gap-4"
        >
            {{-- Ringkasan seluruh data di kiri, aksi di kanan. Label saat memproses: teks sendiri, tidak ada di Figma. --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-body-sm text-text-secondary tabular-nums">
                    {{ \App\Support\Format::angka($totalProduk) }} produk Pawoon{{ $baruDiimpor ? ' berhasil diimpor' : '' }} ·
                    <span x-text="terhubung.toLocaleString('id-ID')">{{ \App\Support\Format::angka($menuTerhubung) }}</span>
                    dari {{ \App\Support\Format::angka($totalMenu) }} menu Ordexa terhubung{{ $baruDiimpor ? '' : $waktuSinkron }}
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($posTerhubung && ! $baruDiimpor)
                        <form method="POST" action="{{ route('pos.mapping.refresh', $setup) }}" x-show="! hasilCocok">
                            @csrf
                            <x-action.button variant="secondary" submit-loading loading-label="Memperbarui…">Perbarui Produk dari POS</x-action.button>
                        </form>
                    @endif

                    {{-- Usulan dari nama produk; pilihan yang belum disimpan ikut dikirim sebagai keadaan sekarang. --}}
                    <form method="POST" action="{{ route('pos.mapping.match', $setup) }}">
                        @csrf
                        <template x-for="[produk, menu] in Object.entries(ubah)" x-bind:key="produk">
                            <input type="hidden" x-bind:name="`pemetaan[${produk}]`" x-bind:value="menu">
                        </template>
                        <x-action.button :variant="$baruDiimpor ? 'primary' : 'secondary'" submit-loading loading-label="Mencocokkan…">Cocokkan Otomatis</x-action.button>
                    </form>

                    <form id="form-pemetaan" method="POST" action="{{ route('pos.mapping.save', $setup) }}">
                        @csrf
                        @method('PUT')
                        <template x-for="[produk, menu] in Object.entries(ubah)" x-bind:key="produk">
                            <input type="hidden" x-bind:name="`pemetaan[${produk}]`" x-bind:value="menu">
                        </template>
                        <x-action.button submit-loading loading-label="Menyimpan…" disabled-when="jumlahUbah === 0" :disabled="$usulan === []">Simpan Pemetaan</x-action.button>
                    </form>
                </div>
            </div>

            {{-- teks sendiri: tidak ada di Figma --}}
            @if ($errors->any())
                <x-feedback.banner color="error">
                    {{ $errors->first() }}
                    <x-slot:action>
                        <x-action.button variant="ghost" :size="28" x-on:click="buang()">Batalkan perubahan</x-action.button>
                    </x-slot:action>
                </x-feedback.banner>
            @endif

            {{-- Baris produk Pawoon dengan pilihan menu. --}}
            <x-data.table caption="Pemetaan produk Pawoon">
                <x-slot:head>
                    @foreach (['Produk Pawoon', 'Harga', 'Menu Ordexa', 'Status'] as $kolom)
                        <x-data.table.header-cell>{{ $kolom }}</x-data.table.header-cell>
                    @endforeach
                </x-slot:head>

                @foreach ($produk as $p)
                    <x-owner.mapping-row :produk="$p" :menus="$daftarMenu" />
                @endforeach

                <x-slot:footer>
                    <x-navigation.pagination :paginator="$produk" label="produk" />
                </x-slot:footer>
            </x-data.table>
        </div>
    @endif
@endsection
