{{--
    T-05 modal Impor Menu dari Pawoon (MNU-7). Disertakan owner/menu/index saat POS terhubung.
    Daftar diambil sebagai JSON dari menu.import.products setiap modal dibuka.

    Data: buka (terbuka saat halaman dimuat).
--}}
@php
    $setup = \App\Support\SetupAwal::parameter(request());
@endphp

<div
    x-data="{
        status: 'memuat',
        produk: [],
        dipilih: [],
        sisaKuota: null,
        galat: '',
        tautanPos: null,
        cari: '',
        kategori: '',

        // Ambil daftar produk terbaru; pilihan yang masih sah dipertahankan.
        async muat() {
            this.status = 'memuat';
            try {
                const balasan = await fetch(@js(route('menu.import.products')), { headers: { Accept: 'application/json' } });
                const data = await balasan.json().catch(() => ({}));
                if (! balasan.ok) {
                    {{-- teks sendiri: tidak ada di Figma --}}
                    this.galat = balasan.status === 429
                        ? 'Terlalu sering mengambil produk. Tunggu sebentar lalu coba lagi.'
                        : (data.galat ?? data.message ?? 'Daftar produk tidak bisa dimuat. Coba lagi.');
                    this.tautanPos = data.tautanPos ?? data.tautan ?? null;
                    this.status = 'galat';
                    return;
                }
                this.produk = data.produk;
                this.sisaKuota = data.sisaKuota;
                this.dipilih = this.dipilih.filter((id) => this.produk.some((p) => p.id_produk_pos === id && p.alasan === null));
                this.status = 'siap';
            } catch (e) {
                {{-- teks sendiri: tidak ada di Figma --}}
                this.galat = 'Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.';
                this.tautanPos = null;
                this.status = 'galat';
            }
        },

        // Baris yang cocok dengan pencarian dan kategori.
        get tersaring() {
            const kata = this.cari.trim().toLowerCase();
            return this.produk.filter((p) => (this.kategori === '' || p.kategori === this.kategori)
                && (kata === '' || `${p.nama} ${p.sku ?? ''}`.toLowerCase().includes(kata)));
        },
        get daftarKategori() {
            return [...new Set(this.produk.map((p) => p.kategori))].sort();
        },
        get bisaDipilih() {
            return this.tersaring.filter((p) => p.alasan === null).map((p) => p.id_produk_pos);
        },
        get semua() {
            return this.bisaDipilih.length > 0 && this.bisaDipilih.every((id) => this.dipilih.includes(id));
        },
        get sebagian() {
            return ! this.semua && this.dipilih.length > 0;
        },
        get lewatKuota() {
            return this.sisaKuota !== null && this.dipilih.length > this.sisaKuota;
        },

        // Kotak di kepala tabel hanya menyentuh baris yang sedang tampil.
        pilihSemua(aktif) {
            const lain = this.dipilih.filter((id) => ! this.bisaDipilih.includes(id));
            this.dipilih = aktif ? [...lain, ...this.bisaDipilih] : lain;
        },
    }"
    x-on:open-modal.window="if ($event.detail === 'impor-menu') muat()"
    @if ($buka) x-init="muat(); const alamat = new URL(window.location); alamat.searchParams.delete('impor'); history.replaceState(null, '', alamat)" @endif
>
    <x-overlay.modal name="impor-menu" title="Impor Menu dari Pawoon" description="Pilih produk Pawoon yang ingin dijual lewat Ordexa." :size="720" :show="$buka">
        <div class="flex flex-col gap-4">
            {{-- Galat dari pengiriman sebelumnya, misalnya melebihi kuota. --}}
            @if ($errors->has('produk'))
                <x-feedback.alert color="error" :title="$errors->first('produk')" />
            @endif

            {{-- Pencarian, kategori, dan jumlah produk. --}}
            <div class="flex flex-wrap items-center gap-3">
                <x-form.search-input name="cari_produk" placeholder="Cari produk Pawoon" value="" x-model="cari" x-on:keydown.enter.prevent="" />
                <div class="w-45">
                    <x-form.select name="saring_kategori" variant="plain" label="Kategori" x-model="kategori">
                        <option value="">Semua kategori</option>
                        <template x-for="k in daftarKategori" x-bind:key="k">
                            <option x-bind:value="k" x-text="k"></option>
                        </template>
                    </x-form.select>
                </div>
                <p x-show="status === 'siap'" x-cloak class="ml-auto text-caption text-text-secondary tabular-nums" x-text="`${produk.length.toLocaleString('id-ID')} produk Pawoon`"></p>
            </div>

            {{-- Sedang mengambil produk. --}}
            <div x-show="status === 'memuat'" class="flex h-94 flex-col items-center justify-center gap-3 rounded-lg border border-border-default text-center">
                <x-feedback.spinner :size="24" label="Memuat produk" />
                <p class="text-body-sm-strong text-text-primary">Mengambil produk dari Pawoon…</p>
                <p class="text-caption text-text-muted">Biasanya hanya beberapa detik.</p>
            </div>

            {{-- Pawoon tidak bisa dibaca. --}}
            <div x-show="status === 'galat'" x-cloak role="alert" class="flex h-94 flex-col items-center justify-center gap-4 rounded-lg border border-border-default px-6 text-center">
                <x-icon name="circle-alert" :size="24" class="text-icon-error" />
                <p class="max-w-80 text-body-sm text-text-primary" x-text="galat"></p>
                {{-- teks sendiri: tidak ada di Figma --}}
                <div class="flex flex-wrap justify-center gap-3">
                    <template x-if="tautanPos">
                        <a x-bind:href="tautanPos" class="inline-flex h-10 items-center rounded-md border border-border-strong px-4 text-body-sm-strong text-text-primary hover:bg-bg-hover">Buka Pengaturan POS Kasir</a>
                    </template>
                    <x-action.button x-on:click="muat()">Coba Lagi</x-action.button>
                </div>
            </div>

            {{-- Daftar produk, digulir (bukan dipaginasi). --}}
            <div x-show="status === 'siap'" x-cloak>
                <x-data.table caption="Produk Pawoon" class="h-94 *:first:h-full">
                    <x-slot:head>
                        <x-data.table.header-cell variant="checkbox" class="sticky top-0 z-10">
                            <x-form.checkbox aria-label="Pilih semua produk yang tampil" x-bind:checked="semua" x-effect="$el.indeterminate = sebagian" x-bind:disabled="bisaDipilih.length === 0" x-on:change="pilihSemua($el.checked)" />
                        </x-data.table.header-cell>
                        @foreach (['Produk Pawoon', 'Kategori', 'Harga', 'Keterangan'] as $kolom)
                            <x-data.table.header-cell class="sticky top-0 z-10">{{ $kolom }}</x-data.table.header-cell>
                        @endforeach
                    </x-slot:head>

                    <template x-for="p in tersaring" x-bind:key="p.id_produk_pos">
                        <x-owner.import-product-row model="dipilih" />
                    </template>
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <tr x-show="tersaring.length === 0">
                        <td colspan="5" class="p-6 text-center text-body-sm text-text-secondary" x-text="produk.length === 0 ? 'Belum ada produk di akun Pawoon ini.' : 'Tidak ada produk yang cocok.'"></td>
                    </tr>
                </x-data.table>
            </div>

            <form id="form-impor" method="POST" action="{{ route('menu.import.store', $setup) }}" class="hidden">
                @csrf
                <template x-for="id in dipilih" x-bind:key="id">
                    <input type="hidden" name="produk[]" x-bind:value="id">
                </template>
            </form>
        </div>

        <x-slot:footer>
            <div class="flex w-full flex-wrap items-center justify-end gap-3 border-t border-border-default pt-4">
                {{-- Jumlah pilihan dan sisa kuota paket. --}}
                <p class="mr-auto text-caption tabular-nums" x-bind:class="lewatKuota ? 'text-warning-strong' : 'text-text-secondary'" aria-live="polite">
                    <span x-text="`${dipilih.length} produk dipilih` + (status === 'siap' ? ` · Sisa kuota: ${sisaKuota === null ? 'tanpa batas' : sisaKuota + ' menu'}` : '')"></span>
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <a x-show="lewatKuota" x-cloak href="{{ route('subscription.index') }}" class="ml-2 rounded-sm text-caption-strong text-text-link hover:underline">Ubah paket</a>
                </p>
                <x-action.button variant="secondary" x-on:click="$dispatch('close-modal', 'impor-menu')" class="min-w-28">Batal</x-action.button>
                <x-action.button form="form-impor" submit-loading disabled-when="status !== 'siap' || dipilih.length === 0 || lewatKuota" :disabled="true" class="min-w-40">
                    <span x-text="dipilih.length ? `Impor ${dipilih.length} Menu` : 'Impor Menu'">Impor Menu</span>
                </x-action.button>
            </div>
        </x-slot:footer>
    </x-overlay.modal>
</div>
