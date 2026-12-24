{{-- C-01 Menu dan C-02 Detail Item (bottom sheet). C-13 adalah halaman ini di dalam frame ponsel layout. --}}
@extends('layouts.customer')

@section('title', $tenant->nama_usaha)

@section('content')
    @php
        $info = $meja->nomor_meja.($bukaHingga ? ' · Buka hingga '.$bukaHingga : '');
        $daftarSheet = $kategori->flatten(1)->where('tersedia', true);
    @endphp

    {{-- Chip menyaring kategori; pilihan dan posisi gulir dipertahankan setelah menambah item. --}}
    <div
        x-data="{
            aktif: -1,
            kunci: 'ordexa.menu.' + window.location.pathname,
            pengatur: null,

            // Pulihkan keadaan sebelum halaman dimuat ulang oleh tambah atau ubah item.
            init() {
                this.tunggu();

                const simpan = JSON.parse(sessionStorage.getItem(this.kunci));
                sessionStorage.removeItem(this.kunci);
                if (! simpan) return;
                this.aktif = simpan.aktif;
                this.$nextTick(() => window.scrollTo(0, simpan.gulir));
            },

            // Harga diperiksa tiap 5 detik; halaman dimuat ulang hanya bila berubah dan tidak ada lembar yang terbuka.
            tunggu() {
                this.pengatur = setTimeout(async () => {
                    try {
                        if (! document.hidden) {
                            // Ditandai sebagai permintaan latar supaya tidak dianggap halaman sebelumnya.
                            const balasan = await fetch(@js($urlVersi), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                            const berubah = balasan.ok && (await balasan.json()).versi !== @js($versiHarga);

                            if (berubah && ! this.$root.querySelector('dialog[open]')) {
                                this.ingat();

                                return window.location.reload();
                            }
                        }
                    } catch {}
                    this.tunggu();
                }, 5000);
            },

            // Kategori dan posisi gulir disimpan sebelum halaman dimuat ulang.
            ingat() {
                sessionStorage.setItem(this.kunci, JSON.stringify({ aktif: this.aktif, gulir: window.scrollY }));
            },

            destroy() {
                clearTimeout(this.pengatur);
            },

            // -1 berarti Semua; daftar dimulai lagi dari atas.
            pilih(urutan) {
                this.aktif = urutan;
                window.scrollTo(0, 0);
            },
        }"
        x-on:submit="clearTimeout(pengatur); ingat()"
        class="flex flex-1 flex-col"
    >
        <x-customer.header :name="$tenant->nama_usaha" :info="$info" :logo="$logoUrl" :history-url="$urlRiwayat">
            {{-- B-09 pesanan yang masih berjalan, termasuk saat memesan susulan. --}}
            @if ($pesananAktif !== [])
                <x-slot:banner>
                    {{-- Satu pesanan langsung ke statusnya; dua atau lebih membuka daftarnya (KT-125). --}}
                    @if (count($pesananAktif) === 1)
                        <x-feedback.banner color="neutral" action-label="Lihat status" :action-href="$pesananAktif[0]['url']" class="flex-nowrap!">
                            <span class="block text-caption text-text-secondary">{{ $pesananAktif[0]['kode'] }} · {{ $pesananAktif[0]['lalu'] }}</span>
                            <span class="block text-body-sm-strong">{{ $pesananAktif[0]['label'] }}</span>
                        </x-feedback.banner>
                    @else
                        <x-feedback.banner color="neutral" action-label="Lihat status" action-sheet="pesanan-aktif" class="flex-nowrap!">
                            <span class="block text-body-sm-strong">{{ count($pesananAktif) }} pesanan belum selesai</span>
                        </x-feedback.banner>
                    @endif
                </x-slot:banner>
            @endif

            @if ($kategori->isNotEmpty())
                <x-slot:categories>
                    {{-- Angka dalam kurung: jumlah menu, termasuk yang habis, sama dengan judul kategori. --}}
                    <x-form.chip :selected="true" selected-when="aktif === -1" x-on:click="pilih(-1)">Semua ({{ $kategori->flatten(1)->count() }})</x-form.chip>
                    @foreach ($kategori->keys() as $namaKategori)
                        <x-form.chip :selected-when="'aktif === '.$loop->index" x-on:click="pilih({{ $loop->index }})">{{ $namaKategori }} ({{ $kategori[$namaKategori]->count() }})</x-form.chip>
                    @endforeach
                </x-slot:categories>
            @endif
        </x-customer.header>

        @if ($errors->any())
            <div class="px-5 pt-4">
                <x-feedback.alert color="error" :title="$errors->first()" />
            </div>
        @endif

        {{-- Menu per kategori, urut nama. --}}
        @forelse ($kategori as $namaKategori => $daftar)
            {{-- Saat Semua, kategori kedua dan seterusnya diberi jarak tambahan. --}}
            <section
                x-show="aktif === -1 || aktif === {{ $loop->index }}"
                @unless ($loop->first) class="pt-4" x-bind:class="{ 'pt-4': aktif === -1 }" @endunless
            >
                <div class="flex items-center justify-between gap-3 px-5 pt-4 pb-2">
                    <h2 class="text-body-strong text-text-primary">{{ $namaKategori }}</h2>
                    <p class="text-caption text-text-muted">{{ $daftar->count() }} menu</p>
                </div>
                @foreach ($daftar as $menu)
                    <x-customer.menu-row
                        :menu-id="$menu['id_menu']"
                        :name="$menu['nama_menu']"
                        :description="$menu['deskripsi']"
                        :price="$menu['harga']"
                        :photo="$menu['foto_url']"
                        :available="$menu['tersedia']"
                        :quantity="$menu['di_keranjang']"
                        :row-key="$menu['kunci_baris']"
                        :has-options="$menu['grup'] !== []"
                        :stock="$menu['stok']"
                        :sheet="'menu-'.$menu['id_menu']"
                        :tenant="$tenant->slug"
                    />
                @endforeach
            </section>
        @empty
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-feedback.empty-state icon="utensils" title="Belum ada menu" description="Silakan pesan langsung ke kasir." />
        @endforelse

        {{-- B-09 daftar pesanan yang masih berjalan. --}}
        @if (count($pesananAktif) > 1)
            <x-overlay.bottom-sheet name="pesanan-aktif" title="Pesananmu">
                <div class="flex flex-col gap-3">
                    @foreach ($pesananAktif as $p)
                        <x-customer.history-item :href="$p['url']" :code="$p['kode']" :detail="$p['detail']" :total="$p['total']" :badge="$p['label']" :color="$p['warna']" />
                    @endforeach
                </div>
            </x-overlay.bottom-sheet>
        @endif

        {{-- C-02: satu bottom sheet per menu yang bisa dipesan. --}}
        <div>
            @foreach ($daftarSheet as $menu)
                @php
                    $gagalDiSini = $errors->any() && (int) old('id_menu') === $menu['id_menu'];
                    $dipilih = $gagalDiSini ? array_map(intval(...), (array) old('opsi', [])) : [];
                    // Porsi yang masih boleh ditambah = sisa stok dikurangi yang sudah di keranjang (KT-117).
                    $maksPorsi = $menu['stok'] === null ? 99 : min(99, max(0, $menu['stok'] - $menu['di_keranjang']));
                    $porsiAwal = $gagalDiSini ? max(1, min((int) old('jumlah', 1), $maksPorsi)) : 1;
                    $adaWajib = collect($menu['grup'])->contains(fn (array $g): bool => $g['min'] > 0);
                @endphp
                <form
                    method="POST"
                    action="{{ route('customer.cart.store', $tenant->slug) }}"
                    x-data="{
                        porsi: @js($porsiAwal),
                        dasar: @js((int) $menu['harga']),
                        tambahan: 0,
                        lengkap: @js(! $adaWajib),

                        // Hitung ulang harga, cek grup wajib, dan kunci pilihan yang sudah mencapai batas.
                        hitung() {
                            let tambahan = 0;
                            let lengkap = true;

                            this.$root.querySelectorAll('fieldset[data-min]').forEach((grup) => {
                                const dipilih = grup.querySelectorAll('input:checked');
                                const maks = Number(grup.dataset.maks);

                                dipilih.forEach((el) => tambahan += Number(el.dataset.harga));
                                if (dipilih.length < Number(grup.dataset.min)) lengkap = false;
                                grup.querySelectorAll('input[type=checkbox]').forEach((el) => {
                                    el.disabled = maks > 1 && ! el.checked && dipilih.length >= maks;
                                });
                            });

                            this.tambahan = tambahan;
                            this.lengkap = lengkap;
                        },

                        // Grup tidak wajib berbatas satu: memilih yang lain melepas pilihan sebelumnya.
                        pilih(event) {
                            const grup = event.target.closest('fieldset[data-min]');

                            if (! grup) return;

                            if (event.target.type === 'checkbox' && event.target.checked && grup.dataset.maks === '1') {
                                grup.querySelectorAll('input').forEach((el) => { if (el !== event.target) el.checked = false; });
                            }

                            this.hitung();
                        },
                    }"
                    x-init="hitung()"
                    x-on:change="pilih($event)"
                >
                    @csrf
                    <input type="hidden" name="id_menu" value="{{ $menu['id_menu'] }}">

                    <x-overlay.bottom-sheet :name="'menu-'.$menu['id_menu']" :label="$menu['nama_menu']" :size="$menu['grup'] === [] ? 488 : 760" :show="$gagalDiSini">
                        <div class="flex flex-col gap-6">
                            {{-- Foto, nama, harga dasar, dan deskripsi. --}}
                            <span class="flex h-40 w-full shrink-0 items-center justify-center overflow-hidden rounded-lg bg-bg-surface-hover text-icon-muted">
                                @if ($menu['foto_url'])
                                    <img src="{{ $menu['foto_url'] }}" alt="{{ $menu['nama_menu'] }}" loading="lazy" class="size-full object-cover">
                                @else
                                    <x-icon name="utensils" :size="40" />
                                @endif
                            </span>
                            <div class="flex flex-col gap-1">
                                <div class="flex items-start justify-between gap-3">
                                    <h2 class="text-h3 text-text-primary">{{ $menu['nama_menu'] }}</h2>
                                    <p class="text-body-strong text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($menu['harga']) }}</p>
                                </div>
                                @if ($menu['deskripsi'])
                                    <p class="text-body-sm text-text-secondary">{{ $menu['deskripsi'] }}</p>
                                @endif
                            </div>

                            @if ($gagalDiSini)
                                <x-feedback.alert color="error" :title="$errors->first()" />
                            @endif

                            {{-- Grup opsi: wajib satu memakai radio, selain itu kotak centang. --}}
                            @foreach ($menu['grup'] as $grup)
                                @php
                                    $radio = $grup['min'] === 1 && $grup['maks'] === 1;
                                    // teks sendiri: selain "Wajib · pilih 1" tidak ada di Figma
                                    $keterangan = match (true) {
                                        $grup['min'] > 0 && $grup['min'] === $grup['maks'] => 'Wajib · pilih '.$grup['min'],
                                        $grup['min'] > 0 => 'Wajib · pilih '.$grup['min'].'-'.$grup['maks'],
                                        $grup['maks'] > 1 => 'Opsional · maks. '.$grup['maks'],
                                        default => 'Opsional',
                                    };
                                @endphp
                                <fieldset data-min="{{ $grup['min'] }}" data-maks="{{ $grup['maks'] }}" class="flex flex-col border-t border-border-default pt-5">
                                    <legend class="sr-only">{{ $grup['nama_grup'] }}, {{ $keterangan }}</legend>
                                    <div class="flex items-center justify-between gap-3" aria-hidden="true">
                                        <p class="text-body-sm-strong text-text-primary">{{ $grup['nama_grup'] }}</p>
                                        <p class="text-caption text-text-muted">{{ $keterangan }}</p>
                                    </div>
                                    @foreach ($grup['opsi'] as $opsi)
                                        <x-form.option-row
                                            :variant="$radio ? 'radio' : 'checkbox'"
                                            :name="$radio ? 'opsi['.$grup['id_grup'].']' : 'opsi[o'.$opsi['id_opsi'].']'"
                                            :value="$opsi['id_opsi']"
                                            :label="$opsi['nama_opsi']"
                                            :price="$opsi['tambahan_harga']"
                                            :checked="in_array($opsi['id_opsi'], $dipilih, true)"
                                            :data-harga="(int) $opsi['tambahan_harga']"
                                        />
                                    @endforeach
                                </fieldset>
                            @endforeach

                            {{-- Catatan untuk dapur. --}}
                            <div class="flex flex-col gap-3 border-t border-border-default pt-5">
                                <div class="flex items-center justify-between gap-3">
                                    <label for="catatan-{{ $menu['id_menu'] }}" class="text-body-sm-strong text-text-primary">Catatan untuk dapur</label>
                                    <span class="text-caption text-text-muted">Opsional</span>
                                </div>
                                <x-form.textarea name="catatan" :id="'catatan-'.$menu['id_menu']" :keep-old="$gagalDiSini" />
                            </div>
                        </div>

                        {{-- Jumlah dan tombol tambah; nonaktif selama opsi wajib belum dipilih. --}}
                        <x-slot:footer class="-mx-5 w-auto! self-stretch border-t border-border-default px-5 pt-3">
                            <div class="flex flex-col gap-2">
                                {{-- Keterangan saat stok sudah mentok. teks sendiri: tidak ada di Figma --}}
                                @if ($menu['stok'] !== null)
                                    @if ($maksPorsi === 0)
                                        <p class="text-caption text-text-muted">Stok tinggal {{ $menu['stok'] }}, sudah di keranjang.</p>
                                    @else
                                        <p x-show="porsi >= {{ $maksPorsi }}" x-cloak class="text-caption text-text-muted">Stok tinggal {{ $menu['stok'] }}</p>
                                    @endif
                                @endif
                                <div class="flex items-center gap-3">
                                    <x-form.stepper name="jumlah" :size="48" :value="$porsiAwal" :max="$maksPorsi" x-model="porsi" class="flex-none" />
                                    <x-action.button submit-loading :size="52" :disabled="$maksPorsi === 0 || ($adaWajib && $dipilih === [])" :disabled-when="$maksPorsi === 0 ? 'true' : '! lengkap'" class="min-w-0 flex-1 px-2!">
                                        Tambah · <span x-text="'Rp' + ((dasar + tambahan) * porsi).toLocaleString('id-ID')">{{ \App\Support\Format::rupiah($menu['harga'] * $porsiAwal) }}</span>
                                    </x-action.button>
                                </div>
                            </div>
                        </x-slot:footer>
                    </x-overlay.bottom-sheet>
                </form>
            @endforeach
        </div>

        @if ($keranjang['jumlah_item'] > 0)
            <x-customer.cart-bar :href="route('customer.cart', $tenant->slug)" :count="$keranjang['jumlah_item']" :total="$keranjang['total']" />
        @endif
    </div>
@endsection
