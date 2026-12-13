{{--
    T-06 Form Item Menu, drawer di atas T-05.

    Data tambahan di luar data T-05: item (null saat tambah; pemetaan.produk dan grupOpsi.opsi.produkVarian dimuat),
    saringan (filter daftar yang dibuka), pilihanProduk (id => nama), produkTerpilih, hargaProduk (id => harga Pawoon),
    isiProduk (id => nama, kategori, deskripsi, foto, harga, grup varian, adaOpsi, dan segar dari Pawoon), adaProduk.
    Isian grup: grup[i][id_grup, asal, id_grup_pos, nama_grup, wajib, opsi][j][id_opsi, id_opsi_pos, id_produk_pos, nama_opsi,
    tambahan_harga]; pratinjau_produk diisi bila seluruh data produk terpilih sudah tampil.
--}}
@extends('owner.menu.index')

@section('laci')
    @php
        $kembali = $saringan + \App\Support\SetupAwal::parameter(request());
        $aksi = $item ? route('menu.update', ['menu' => $item] + $kembali) : route('menu.store', $kembali);
        $penuhUntukBaru = $item === null && $sisaKuota === 0;
        $ribuan = fn (mixed $n): string => is_numeric($n) ? number_format((int) $n, 0, ',', '.') : (string) $n;

        // Grup opsi dari isian terakhir (sesudah galat) atau dari data tersimpan.
        $grupSumber = old('grup', $errors->any() ? [] : collect($item?->grupOpsi ?? [])->map(fn ($g) => [
            'id_grup' => $g->id_grup,
            'nama_grup' => $g->nama_grup,
            'wajib' => $g->wajib,
            'opsi' => $g->opsi->map(fn ($o) => ['id_opsi' => $o->id_opsi, 'nama_opsi' => $o->nama_opsi, 'tambahan_harga' => $o->tambahan_harga])->all(),
        ])->all());
        // Penanda grup varian dan pilihan yang variannya hilang diambil dari data tersimpan.
        $grupVarian = collect($item?->grupOpsi ?? [])->where('dari_varian', true)->pluck('id_grup')->all();
        $opsiHilang = collect($item?->grupOpsi ?? [])->flatMap->opsi->filter->variannyaHilang()->pluck('id_opsi')->all();
        // Opsi yang tambahan harganya mengikuti Pawoon selama pasangan menu tidak diganti.
        $opsiTerkunci = $item?->hargaPos() === null ? [] : $item->opsiVarianBerharga()->pluck('id_opsi')
            ->merge($item->pemetaan->produk->punya_opsi ? $item->grupOpsi->flatMap->opsi->whereNotNull('id_opsi_pos')->pluck('id_opsi') : [])->all();
        $grupAwal = collect(is_array($grupSumber) ? $grupSumber : [])->values()->map(fn ($g, $i) => [
            'kunci' => $i,
            'dariVarian' => ($g['asal'] ?? '') === 'varian' || in_array((int) ($g['id_grup'] ?? 0), $grupVarian, true),
            // Grup yang belum tersimpan tetapi berasal dari Pawoon adalah pratinjau.
            'pratinjau' => filled($g['asal'] ?? null) && blank($g['id_grup'] ?? null),
            'asal' => (string) ($g['asal'] ?? ''),
            'id_grup' => $g['id_grup'] ?? '',
            'id_grup_pos' => (string) ($g['id_grup_pos'] ?? ''),
            'nama_grup' => (string) ($g['nama_grup'] ?? ''),
            'wajib' => ! empty($g['wajib']) ? '1' : '0',
            'opsi' => collect($g['opsi'] ?? [])->values()->map(fn ($o, $j) => [
                'kunci' => $j,
                'id_opsi' => $o['id_opsi'] ?? '',
                'id_opsi_pos' => (string) ($o['id_opsi_pos'] ?? ''),
                'id_produk_pos' => (string) ($o['id_produk_pos'] ?? ''),
                'pratinjau' => filled($g['asal'] ?? null) && blank($o['id_opsi'] ?? null) && (filled($o['id_opsi_pos'] ?? null) || filled($o['id_produk_pos'] ?? null)),
                'nama_opsi' => (string) ($o['nama_opsi'] ?? ''),
                'tambahan_harga' => $ribuan($o['tambahan_harga'] ?? ''),
                'hilang' => in_array((int) ($o['id_opsi'] ?? 0), $opsiHilang, true),
                'terkunci' => in_array((int) ($o['id_opsi'] ?? 0), $opsiTerkunci, true)
                    || (filled($g['asal'] ?? null) && blank($o['id_opsi'] ?? null) && (filled($o['id_opsi_pos'] ?? null) || filled($o['id_produk_pos'] ?? null))),
            ])->all(),
        ])->all();
        $galatGrup = collect($errors->getMessages())->filter(fn ($v, $k) => str_starts_with($k, 'grup'))->flatten()->first();

        $kategoriAwal = (string) old('kategori', $item?->kategori);
        // Kategori awal yang belum ada di daftar (misalnya dari isian lama) tetap jadi pilihan di dropdown.
        $kategoriLuar = $kategoriAwal !== '' && ! in_array($kategoriAwal, $daftarKategori, true);
        $hargaAwal = old('harga', $item?->harga);
        $produkAwal = (string) old('id_produk_pos', $produkTerpilih);
    @endphp

    <div
        x-data="{
            grup: @js($grupAwal),
            draf: { nama_grup: '', wajib: '1', opsi: [] },
            indeks: null,
            urutan: 1000,
            galatDraf: '',
            produk: @js($produkAwal),
            produkTersimpan: @js((string) $produkTerpilih),
            hargaProduk: @js((object) $hargaProduk),
            harga: @js($ribuan($hargaProduk[$produkAwal] ?? $hargaAwal)),
            hargaSendiri: @js($ribuan($hargaAwal)),

            namaMenu: @js((string) old('nama_menu', $item?->nama_menu)),
            daftarKategori: @js(array_values(array_unique(array_merge(array_diff($daftarKategori, ['__baru']), $kategoriAwal !== '' ? [$kategoriAwal] : [])))),
            kategoriTambahan: [],
            katPilihan: @js($kategoriAwal),
            isiProduk: @js((object) $isiProduk),
            isianSendiri: null,
            deskripsi: @js(str_replace("\r\n", "\n", (string) old('deskripsi', $item?->deskripsi))),
            alamatProduk: @js(route('menu.pos-product', ['idProduk' => '__ID__'])),
            pratinjauProduk: @js((string) old('pratinjau_produk')),
            varianDisimpan: [],
            urutanPilih: 0,
            memuat: false,
            gagal: '',

            // Pasang foto titipan bila form dibuka lagi sesudah galat.
            init() {
                if (this.produk !== this.produkTersimpan) this.$nextTick(() => this.titipFoto(this.isiProduk[this.produk]?.foto));
            },
            // Pilihan produk berubah: yang perlu dibaca ulang ditunggu dulu, lainnya langsung dipasang.
            isiDariProduk() {
                const nomor = ++this.urutanPilih;
                const info = this.produk === this.produkTersimpan ? null : this.isiProduk[this.produk];
                this.memuat = false;
                this.gagal = '';
                if (info?.segar) this.muatSegar(this.produk, nomor);
                else if (info) this.pasang(this.produk, info, [], ! info.adaOpsi);
                else this.pulihkan();
            },
            // Kembali ke isian sendiri saat produk dikosongkan, dikembalikan, atau tidak bisa dipakai.
            pulihkan() {
                this.bersihkanPratinjau();
                this.pilihProduk();
                if (this.produk === this.produkTersimpan) this.grup.unshift(...this.varianDisimpan.splice(0));
                else this.sisihkanVarian();
                this.titipFoto(null);
                if (this.isianSendiri === null) return;
                const asal = this.isianSendiri;
                this.isianSendiri = null;
                this.namaMenu = asal.nama;
                this.aturKategori(asal.kategori);
                this.aturDeskripsi(asal.deskripsi);
            },
            // Semua data produk dipasang sekaligus; lengkap berarti Opsi Tambahannya ikut terbaca.
            pasang(id, info, grupPawoon, lengkap) {
                this.bersihkanPratinjau();
                this.pilihProduk();
                this.isianSendiri ??= { nama: this.namaMenu, kategori: this.katPilihan, deskripsi: this.deskripsi };
                this.namaMenu = info.nama;
                {{-- Deskripsi atau kategori yang kosong di Pawoon tidak menghapus isian sendiri. --}}
                this.aturDeskripsi(info.deskripsi || this.isianSendiri.deskripsi);
                this.kategoriDariProduk(info);
                this.titipFoto(info.foto);
                this.sisihkanVarian();
                if (info.varian) this.tambahPratinjau('varian', { ...info.varian, wajib: true });
                grupPawoon.forEach((g) => this.tambahPratinjau('pawoon', g));
                if (lengkap) this.pratinjauProduk = id;
            },
            // Kategori produk dipakai bila ada; bila kosong, pilihan sendiri yang dipasang.
            kategoriDariProduk(info) {
                this.aturKategori(info.kategori === '' ? this.isianSendiri.kategori : info.kategori);
            },
            // Grup dari pilihan sebelumnya dibuang; grup buatan sendiri tetap.
            bersihkanPratinjau() {
                this.grup = this.grup.filter((g) => ! g.pratinjau);
                this.pratinjauProduk = '';
            },
            // Grup varian milik pasangan tersimpan disembunyikan selama produk lain dipilih.
            sisihkanVarian() {
                this.varianDisimpan.push(...this.grup.filter((g) => g.dariVarian));
                this.grup = this.grup.filter((g) => ! g.dariVarian);
            },
            // Tambahkan satu grup Pawoon ke daftar, kecuali sudah ada atau daftarnya penuh.
            tambahPratinjau(asal, g) {
                if (this.grup.length >= 10 || this.grup.some((x) => x.id_grup_pos === g.id_grup_pos)) return;
                this.grup.push({
                    kunci: this.urutan++, pratinjau: true, asal, dariVarian: asal === 'varian', id_grup: '',
                    id_grup_pos: g.id_grup_pos, nama_grup: g.nama_grup, wajib: g.wajib ? '1' : '0',
                    opsi: g.opsi.map((o) => ({
                        kunci: this.urutan++, pratinjau: true, terkunci: true, hilang: false, id_opsi: '',
                        id_opsi_pos: o.id_opsi_pos ?? '', id_produk_pos: o.id_produk_pos ?? '',
                        nama_opsi: o.nama_opsi, tambahan_harga: this.ribuan(o.tambahan_harga),
                    })),
                });
            },
            // Produk dibaca ulang dari Pawoon, paling lama 15 detik; jawaban untuk pilihan yang sudah diganti diabaikan.
            async muatSegar(id, nomor) {
                this.memuat = true;
                let data = null;
                try {
                    const balasan = await fetch(this.alamatProduk.replace('__ID__', encodeURIComponent(id)), { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(15000) });
                    if (balasan.ok) data = await balasan.json();
                } catch {}
                if (data?.info) await this.siapkanFoto(data.info.foto);
                if (nomor !== this.urutanPilih) return;
                this.memuat = false;
                if (data === null) {
                    const simpanan = this.isiProduk[id];
                    this.pasang(id, simpanan, [], ! simpanan.adaOpsi);
                    {{-- teks sendiri: tidak ada di Figma --}}
                    this.gagal = 'Data terbaru belum bisa diambil dari Pawoon. Isian memakai data terakhir; Opsi Tambahan bisa menyusul lewat Perbarui Produk dari POS.';
                } else if (! data.info) {
                    delete this.hargaProduk[id];
                    this.pulihkan();
                    {{-- teks sendiri: tidak ada di Figma --}}
                    this.gagal = 'Produk ini sudah tidak dijual di Pawoon. Pilih produk lain.';
                } else {
                    this.isiProduk[id] = data.info;
                    if (data.info.harga > 0) this.hargaProduk[id] = data.info.harga;
                    else delete this.hargaProduk[id];
                    this.pasang(id, data.info, data.grup, true);
                }
            },
            // Foto diunduh dulu supaya muncul bersamaan dengan isian lain; ditunggu paling lama 5 detik.
            siapkanFoto(url) {
                if (! url) return;
                return new Promise((selesai) => {
                    const gambar = new Image();
                    gambar.onload = gambar.onerror = selesai;
                    setTimeout(selesai, 5000);
                    gambar.src = url;
                });
            },
            // Foto produk hanya dititipkan; unggahan sendiri tetap didahulukan.
            titipFoto(url) {
                this.$dispatch('pratinjau-gambar', { nama: 'foto', url: url ?? null });
            },
            // Isi deskripsi beserta penghitung hurufnya.
            aturDeskripsi(teks) {
                this.deskripsi = teks;
                this.$nextTick(() => document.getElementById('deskripsi-menu')?.dispatchEvent(new Event('input', { bubbles: true })));
            },
            // Kategori yang sudah ada di daftar, dengan ejaan yang tersimpan.
            adaKategori(nama) {
                return this.daftarKategori.find((k) => k.toLowerCase() === nama.toLowerCase()) ?? null;
            },
            // Pilih kategori di dropdown; yang belum ada di daftar (dari produk Pawoon atau modal) ditambahkan sebagai pilihan.
            aturKategori(nama) {
                const ada = nama === '' ? '' : this.adaKategori(nama);
                if (ada === null) {
                    this.daftarKategori.push(nama);
                    this.kategoriTambahan.push(nama);
                }
                this.$nextTick(() => {
                    this.katPilihan = ada ?? nama;
                    this.$nextTick(() => this.segarkanKategori());
                });
            },
            {{-- Warna teks dropdown mengikuti peristiwa change, jadi dikirim sendiri. --}}
            segarkanKategori() {
                document.getElementById('kategori-menu')?.dispatchEvent(new Event('change', { bubbles: true }));
            },

            // Harga terkunci selama produk yang dipilih punya harga di Pawoon.
            get terkunci() {
                return Boolean(this.hargaProduk[this.produk]);
            },
            // Ganti pasangan: harga mengikuti produk itu, atau kembali ke isian sendiri.
            pilihProduk() {
                this.harga = this.terkunci ? this.ribuan(this.hargaProduk[this.produk]) : this.hargaSendiri;
            },
            // Tambahan harga opsi asal Pawoon ikut terkunci selama pasangannya tetap.
            opsiTerkunci(o) {
                return Boolean(o.terkunci) && (o.pratinjau || this.produk === this.produkTersimpan);
            },

            // Tulis angka dengan titik ribuan.
            ribuan(nilai) {
                return String(nilai ?? '').replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            },
            opsiKosong() {
                return { kunci: this.urutan++, id_opsi: '', nama_opsi: '', tambahan_harga: '' };
            },
            // Buka modal untuk grup baru (null) atau grup yang sudah ada.
            buka(i) {
                this.indeks = i;
                this.galatDraf = '';
                this.draf = i === null
                    ? { kunci: this.urutan++, id_grup: '', nama_grup: '', wajib: '1', opsi: [this.opsiKosong()] }
                    : JSON.parse(JSON.stringify(this.grup[i]));
                this.$dispatch('open-modal', 'grup-opsi');
            },
            // Baris opsi kosong dibuang; nama grup dan minimal satu opsi wajib.
            simpanGrup() {
                const opsi = this.draf.opsi.filter((o) => o.nama_opsi.trim() !== '' || o.tambahan_harga !== '');
                {{-- teks sendiri: tidak ada di Figma --}}
                this.galatDraf = this.draf.nama_grup.trim() === '' ? 'Isi nama grup opsi.'
                    : opsi.length === 0 ? 'Tambahkan minimal satu opsi di grup ini.'
                    : opsi.some((o) => o.nama_opsi.trim() === '') ? 'Isi nama opsi.' : '';
                if (this.galatDraf !== '') return;
                const hasil = { ...this.draf, opsi };
                if (this.indeks === null) this.grup.push(hasil);
                else this.grup.splice(this.indeks, 1, hasil);
                this.$dispatch('close-modal', 'grup-opsi');
            },
            // Satu baris keterangan grup di daftar.
            ringkasan(g) {
                const aturan = g.wajib === '1' ? 'Wajib · pilih 1' : 'Opsional · boleh lebih dari 1';
                const isi = g.opsi.map((o) => {
                    const tambah = Number(o.tambahan_harga.replace(/\D/g, ''));
                    const teks = tambah > 0 ? `${o.nama_opsi} (+Rp${this.ribuan(tambah)})` : o.nama_opsi;
                    {{-- teks sendiri: tidak ada di Figma --}}
                    return o.hilang ? `${teks} (tidak ada di POS)` : teks;
                }).join(', ');
                return `${aturan} · ${isi}`;
            },
        }"
    >
        <x-overlay.side-panel name="menu-laci" :title="$item ? 'Ubah Menu' : 'Tambah Menu'" :show="true" :close-href="route('menu.index', $kembali)">
            <form id="form-menu" method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf
                @if ($item)
                    @method('PUT')
                @endif

                {{-- teks sendiri: tidak ada di Figma --}}
                @if ($errors->has('kuota') || $penuhUntukBaru)
                    <x-feedback.banner color="warning" action-label="Ubah Paket" :action-href="route('subscription.index')">{{ $errors->first('kuota') ?: 'Kuota menu paketmu sudah penuh.' }}</x-feedback.banner>
                @endif

                {{-- Keadaan pembacaan data produk dari Pawoon, di atas karena menyangkut seluruh isian. --}}
                {{-- teks sendiri: tidak ada di Figma sebelumnya --}}
                <div x-show="memuat" x-cloak class="flex items-center gap-2">
                    <x-feedback.spinner :size="16" />
                    <p role="status" class="text-caption text-primary-strong">Mengambil data terbaru dari Pawoon...</p>
                </div>
                <p x-show="gagal !== ''" x-cloak role="status" class="text-caption text-warning-strong" x-text="gagal"></p>

                {{-- Isian yang datang dari Pawoon diredupkan dan dikunci selama datanya dibaca. --}}
                <div class="flex flex-col gap-5 transition-opacity" x-bind:inert="memuat" x-bind:class="memuat && 'opacity-50'">
                    {{-- Foto di kiri; nama, kategori, dan harga di kanan. --}}
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:gap-6">
                        <x-form.image-upload name="foto" hint="Maks. 2 MB" :current="$item?->foto ? asset('storage/'.$item->foto) : null" alt="Foto menu" />

                        <div class="flex min-w-0 flex-1 flex-col gap-5">
                            <x-form.input name="nama_menu" label="Nama menu" :value="$item?->nama_menu" maxlength="150" x-model="namaMenu" required />

                            <div class="grid gap-4 sm:grid-cols-2">
                                {{-- Kategori dipilih dari daftar. Kategori baru dibuat lewat Kelola Kategori di T-05. --}}
                                <div>
                                    <x-form.select name="kategori" id="kategori-menu" label="Kategori" placeholder="Pilih kategori" :selected="$kategoriAwal" x-model="katPilihan" :required="true">
                                        @foreach ($daftarKategori as $k)
                                            {{-- Nama penanda yang terlanjur tersimpan tidak ditawarkan lagi. --}}
                                            @continue($k === '__baru')
                                            <option value="{{ $k }}" @selected($kategoriAwal === $k)>{{ $k }}</option>
                                        @endforeach
                                        @if ($kategoriLuar)
                                            <option value="{{ $kategoriAwal }}" selected>{{ $kategoriAwal }}</option>
                                        @endif
                                        {{-- Kategori dari produk Pawoon yang belum ada di daftar, ikut terdaftar saat menu disimpan. --}}
                                        <template x-for="k in kategoriTambahan" :key="k">
                                            <option :value="k" x-text="k"></option>
                                        </template>
                                    </x-form.select>
                                    @if ($daftarKategori === [])
                                        {{-- teks sendiri: tidak ada di Figma --}}
                                        <p class="mt-1 text-caption text-text-muted">Buat lewat Kelola Kategori.</p>
                                    @endif
                                </div>

                                {{-- Harga terkunci (teks redup) selama mengikuti produk Pawoon. --}}
                                <div>
                                    <x-form.input name="harga" label="Harga" prefix="Rp" inputmode="numeric" :value="$ribuan($hargaProduk[$produkAwal] ?? $hargaAwal)" x-model="harga" x-on:input="harga = ribuan($el.value); hargaSendiri = harga" x-bind:readonly="terkunci" class="read-only:text-text-muted" required />
                                </div>
                            </div>
                        </div>
                    </div>

                    <x-form.textarea name="deskripsi" id="deskripsi-menu" label="Deskripsi" tag="Opsional" :value="$item?->deskripsi" maxlength="1000" over-limit-message="Deskripsi maksimal 1000 karakter." x-model="deskripsi" />
                </div>

                {{-- Pemetaan ke produk Pawoon dan saklar ketersediaan. --}}
                <div class="grid items-start gap-4 sm:grid-cols-5">
                    <div class="sm:col-span-3">
                        {{-- Isian mati tidak ikut terkirim, jadi pemetaan tidak berubah saat daftar produk belum ada. --}}
                        <x-form.select name="id_produk_pos" label="Produk POS" :selected="$produkTerpilih" :disabled="! $adaProduk" helper="Bisa dihubungkan nanti di Pengaturan POS Kasir." x-model="produk" x-on:change="isiDariProduk()">
                            {{-- teks sendiri: tidak ada di Figma --}}
                            <option value="" @selected(blank(old('id_produk_pos', $produkTerpilih)))>Belum terhubung</option>
                            @foreach ($pilihanProduk as $id => $nama)
                                <option value="{{ $id }}" @selected((string) old('id_produk_pos', $produkTerpilih) === (string) $id)>{{ $nama }}</option>
                            @endforeach
                        </x-form.select>
                    </div>
                    {{-- Ketersediaan ikut diredupkan selama data dibaca; hanya Produk POS yang tetap bisa dipilih. --}}
                    <div class="transition-opacity sm:col-span-2" x-bind:inert="memuat" x-bind:class="memuat && 'opacity-50'">
                        {{-- Stok habis di POS mengunci saklar. Isiannya tidak dikirim, jadi pilihan Owner yang tersimpan tidak berubah (KT-117). --}}
                        @php $habisStok = (bool) $item?->stokHabis(); @endphp
                        {{-- teks sendiri: tidak ada di Figma --}}
                        <x-form.field id="tersedia" label="Ketersediaan" :helper="$habisStok ? 'Stok habis di Pawoon. Tambah stok di Pawoon supaya bisa dipesan lagi.' : null">
                            <div class="flex h-11 items-center justify-between gap-3 rounded-md border border-border-strong px-3">
                                <span class="text-body-sm text-text-primary" aria-hidden="true">{{ $habisStok ? 'Stok habis' : 'Tersedia untuk dipesan' }}</span>
                                @if ($habisStok)
                                    <x-form.toggle id="tersedia" label="Tersedia untuk dipesan" hide-label :checked="false" disabled />
                                @else
                                    <input type="hidden" name="tersedia" value="0">
                                    <x-form.toggle name="tersedia" id="tersedia" label="Tersedia untuk dipesan" hide-label :checked="(bool) old('tersedia', $item?->tersedia ?? true)" />
                                @endif
                            </div>
                        </x-form.field>
                    </div>
                </div>

                {{-- Opsi dan varian: daftar grup, diubah lewat modal. --}}
                <section class="flex flex-col gap-3 border-t border-border-default pt-6 transition-opacity" x-bind:inert="memuat" x-bind:class="memuat && 'opacity-50'">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <h3 class="text-h4 text-text-primary">Opsi &amp; varian</h3>
                            <p class="text-caption text-text-muted">Contoh: ukuran, tingkat manis, topping.</p>
                        </div>
                        <x-action.button variant="secondary" icon="plus" x-on:click="buka(null)" disabled-when="grup.length >= 10">Tambah grup opsi</x-action.button>
                    </div>

                    @if ($galatGrup)
                        <x-feedback.alert color="error" :title="$galatGrup" />
                    @endif

                    <p x-show="grup.length === 0" @if ($grupAwal !== []) x-cloak @endif class="rounded-lg border border-dashed border-border-strong px-4 py-5 text-center text-caption text-text-muted">
                        {{ $item ? 'Belum ada grup opsi.' : 'Belum ada grup opsi. Tambahkan bila menu punya pilihan ukuran, rasa, atau topping.' }}
                    </p>

                    <template x-for="(g, i) in grup" x-bind:key="g.kunci">
                        <div class="flex items-center gap-3 rounded-lg border border-border-default px-4 py-3">
                            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <p class="truncate text-body-sm-strong text-text-primary" x-text="g.nama_grup"></p>
                                <p class="text-caption text-text-secondary" x-text="ringkasan(g)"></p>
                            </div>
                            <x-action.button variant="ghost" x-on:click="buka(i)">Ubah</x-action.button>
                            {{-- Grup varian mengikuti Pawoon: tombol hapusnya redup, penjelasannya muncul saat disorot. --}}
                            {{-- teks sendiri: tidak ada di Figma sebelumnya --}}
                            <span class="flex" x-show="g.dariVarian" title="Mengikuti varian di Pawoon">
                                <x-action.icon-button icon="trash-2" label="Tidak bisa dihapus, mengikuti varian di Pawoon" variant="danger-outline" :disabled="true" />
                            </span>
                            <span class="flex" x-show="! g.dariVarian">
                                <x-action.icon-button icon="trash-2" label="Hapus grup opsi" variant="danger-outline" x-bind:aria-label="'Hapus grup ' + g.nama_grup" x-on:click="grup.splice(i, 1)" />
                            </span>
                        </div>
                    </template>

                    {{-- Isian yang benar-benar dikirim; grup kosong berarti semua grup dihapus. --}}
                    <input type="hidden" name="grup" value="">
                    <input type="hidden" name="pratinjau_produk" x-bind:value="pratinjauProduk">
                    <template x-for="(g, i) in grup" x-bind:key="g.kunci">
                        <div class="hidden">
                            <input type="hidden" x-bind:name="`grup[${i}][id_grup]`" x-bind:value="g.id_grup">
                            <input type="hidden" x-bind:name="`grup[${i}][asal]`" x-bind:value="g.asal">
                            <input type="hidden" x-bind:name="`grup[${i}][id_grup_pos]`" x-bind:value="g.id_grup_pos">
                            <input type="hidden" x-bind:name="`grup[${i}][nama_grup]`" x-bind:value="g.nama_grup">
                            <input type="hidden" x-bind:name="`grup[${i}][wajib]`" x-bind:value="g.wajib">
                            <template x-for="(o, j) in g.opsi" x-bind:key="o.kunci">
                                <div>
                                    <input type="hidden" x-bind:name="`grup[${i}][opsi][${j}][id_opsi]`" x-bind:value="o.id_opsi">
                                    <input type="hidden" x-bind:name="`grup[${i}][opsi][${j}][id_opsi_pos]`" x-bind:value="o.id_opsi_pos">
                                    <input type="hidden" x-bind:name="`grup[${i}][opsi][${j}][id_produk_pos]`" x-bind:value="o.id_produk_pos">
                                    <input type="hidden" x-bind:name="`grup[${i}][opsi][${j}][nama_opsi]`" x-bind:value="o.nama_opsi">
                                    <input type="hidden" x-bind:name="`grup[${i}][opsi][${j}][tambahan_harga]`" x-bind:value="o.tambahan_harga">
                                </div>
                            </template>
                        </div>
                    </template>
                </section>
            </form>

            <x-slot:footer>
                <x-action.button variant="secondary" x-on:click="$el.closest('dialog').close()" class="min-w-30">Batal</x-action.button>
                <x-action.button form="form-menu" submit-loading :disabled="$penuhUntukBaru" :disabled-when="$penuhUntukBaru ? 'true' : 'memuat'" class="min-w-34">{{ $item ? 'Simpan Perubahan' : 'Simpan Menu' }}</x-action.button>
            </x-slot:footer>
        </x-overlay.side-panel>

        {{-- T-06 Tambah Grup Opsi (modal). --}}
        <x-overlay.modal name="grup-opsi" title="Tambah Grup Opsi">
            <div class="flex flex-col gap-4">
                <x-form.input name="draf_nama_grup" label="Nama grup" maxlength="100" x-model="draf.nama_grup" x-on:keydown.enter.prevent="simpanGrup()" />

                {{-- teks sendiri: tidak ada di Figma --}}
                <p x-show="draf.dariVarian" x-cloak class="text-caption text-text-secondary">Pilihan mengikuti varian di Pawoon. Nama bisa diubah.</p>
                {{-- teks sendiri: tidak ada di Figma sebelumnya --}}
                <p x-show="draf.opsi.some((o) => opsiTerkunci(o))" x-cloak class="text-caption text-text-secondary">Tambahan harga mengikuti Pawoon.</p>

                <fieldset class="flex flex-col gap-2" x-show="! draf.dariVarian">
                    <legend class="mb-2 text-label text-text-primary">Aturan pilihan</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['1' => ['Wajib', 'Pelanggan harus pilih 1'], '0' => ['Opsional', 'Boleh pilih lebih dari 1']] as $nilai => [$judul, $penjelasan])
                            <x-form.radio name="draf_aturan" :value="$nilai" x-model="draf.wajib" wrapper-class="flex! w-full gap-3! rounded-md border border-border-strong p-3 has-checked:border-primary-default has-checked:bg-primary-subtle">
                                <span class="flex flex-col">
                                    <span class="text-body-sm-strong text-text-primary">{{ $judul }}</span>
                                    <span class="text-caption text-text-secondary">{{ $penjelasan }}</span>
                                </span>
                            </x-form.radio>
                        @endforeach
                    </div>
                </fieldset>

                <div class="flex flex-col gap-2">
                    <p class="text-label text-text-primary">Daftar opsi</p>
                    <div class="flex gap-3 text-caption text-text-muted" aria-hidden="true">
                        <span class="flex-1">Nama opsi</span>
                        <span class="w-30">Tambahan harga</span>
                        <span class="w-8"></span>
                    </div>
                    <template x-for="(o, j) in draf.opsi" x-bind:key="o.kunci">
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <x-form.input name="draf_nama_opsi" :size="40" aria-label="Nama opsi" maxlength="100" x-bind:id="'draf-opsi-' + o.kunci" x-model="o.nama_opsi" x-on:keydown.enter.prevent="simpanGrup()" />
                            </div>
                            <div class="w-30">
                                <x-form.input name="draf_tambahan" :size="40" prefix="Rp" aria-label="Tambahan harga" inputmode="numeric" x-bind:id="'draf-harga-' + o.kunci" x-model="o.tambahan_harga" x-on:input="o.tambahan_harga = ribuan($el.value)" x-bind:readonly="opsiTerkunci(o)" class="read-only:text-text-muted" x-on:keydown.enter.prevent="simpanGrup()" />
                            </div>
                            <span class="flex" x-show="! draf.dariVarian">
                                <x-action.icon-button icon="trash-2" label="Hapus opsi" variant="danger-outline" x-on:click="draf.opsi.splice(j, 1)" />
                            </span>
                        </div>
                    </template>
                    <span class="flex self-start" x-show="! draf.dariVarian">
                        <x-action.button variant="ghost" icon="plus" x-on:click="draf.opsi.push(opsiKosong())" disabled-when="draf.opsi.length >= 30">Tambah opsi</x-action.button>
                    </span>
                </div>

                <p x-show="galatDraf !== ''" x-cloak role="alert" class="text-caption text-error-strong" x-text="galatDraf"></p>
            </div>

            <x-slot:footer>
                <x-action.button variant="secondary" x-on:click="$dispatch('close-modal', 'grup-opsi')" class="min-w-28">Batal</x-action.button>
                <x-action.button x-on:click="simpanGrup()">Simpan Grup</x-action.button>
            </x-slot:footer>
        </x-overlay.modal>
    </div>
@endsection
