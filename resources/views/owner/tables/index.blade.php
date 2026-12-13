{{--
    T-07 Meja & QR beserta modal Tambah, Ubah, dan Hapus Meja. Modal cetak T-08 di owner/tables/print-qr.

    Data: meja (paginator: id_meja, nama, kode, dibuat, baru, alamat, qr), q, totalMeja,
    namaPaket, sisaKuota (null = tanpa batas), maksSekali, namaBerikutnya, semuaMeja
    (id => nama), namaUsaha, banners.
--}}
@extends('layouts.dashboard')

@php
    $setup = \App\Support\SetupAwal::parameter(request());
    $penuh = $sisaKuota === 0;
    // Nomor pertama untuk pratinjau nama meja baru.
    $nomorAwal = (int) preg_replace('/\D/', '', $namaBerikutnya);
    $galatUbah = $errors->first('nomor_meja');
    $mejaDiubah = [
        'id' => old('id_meja'),
        'judul' => $semuaMeja[old('id_meja')] ?? '',
        'nama' => (string) old('nomor_meja', ''),
    ];
@endphp

@section('title', 'Meja & QR')
@section('subtitle', 'Setiap meja punya kode QR unik. Unduh atau cetak, lalu tempel di meja.')

@section('actions')
    @if ($totalMeja > 0)
        <x-action.button variant="secondary" icon="printer" class="min-w-34" x-data x-on:click="$dispatch('open-modal', 'cetak-qr')">Cetak QR</x-action.button>
    @endif
    <x-action.button icon="plus" :disabled="$penuh" x-data x-on:click="$dispatch('open-modal', 'tambah-meja')">Tambah Meja</x-action.button>
@endsection

@section('banner')
    {{-- teks sendiri: tidak ada di Figma. TBD: KT-26 --}}
    @if ($penuh)
        <x-feedback.banner color="warning" action-label="Ubah Paket" :action-href="route('subscription.index')">Kuota meja paket {{ $namaPaket }} sudah penuh.</x-feedback.banner>
    @endif
@endsection

@section('content')
    <div
        x-data="{
            diubah: @js($mejaDiubah),
            galat: @js($galatUbah),
            alamatUbah: @js(route('tables.update', ['meja' => '__id__'])),

            // Isi modal Ubah dengan meja yang dipilih.
            ubah(id, nama) {
                if (String(this.diubah.id) !== String(id)) this.galat = '';
                this.diubah = { id, judul: nama, nama };
                this.$dispatch('open-modal', 'ubah-meja');
            },
        }"
        x-effect="document.getElementById('ubah-meja-title').textContent = diubah.judul ? `Ubah ${diubah.judul}` : 'Ubah Meja'"
        class="flex flex-col gap-4"
    >
        @if ($totalMeja === 0)
            {{-- Belum ada meja. --}}
            <div class="flex min-h-75 items-center justify-center rounded-lg border border-dashed border-border-strong">
                <x-feedback.empty-state icon="qr-code" title="Belum ada meja" description="Isi jumlah meja, nomor dan kode QR dibuat otomatis. Lalu cetak dan tempel di setiap meja.">
                    <x-slot:action>
                        <x-action.button :disabled="$penuh" x-on:click="$dispatch('open-modal', 'tambah-meja')">Tambah Meja</x-action.button>
                    </x-slot:action>
                </x-feedback.empty-state>
            </div>
        @else
            {{-- Pencarian dan jumlah meja. --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form method="GET" action="{{ route('tables.index') }}">
                    @foreach ($setup as $nama => $nilai)
                        <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                    @endforeach
                    <x-form.search-input name="q" placeholder="Cari meja" :value="$q" live />
                </form>
                <p class="text-body-sm text-text-secondary tabular-nums">{{ \App\Support\Format::angka($totalMeja) }} meja</p>
            </div>

            {{-- Bagian hasil: diganti langsung saat mengetik di pencarian. --}}
            <div data-hasil-cari="meja" class="flex flex-col gap-4">
            @if ($meja->total() === 0)
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-data.card>
                    <x-feedback.empty-state placement="card" icon="search" title="Tidak ada meja yang cocok" description="Coba kata lain.">
                        <x-slot:action>
                            <x-action.button variant="secondary" :href="route('tables.index', $setup)">Hapus pencarian</x-action.button>
                        </x-slot:action>
                    </x-feedback.empty-state>
                </x-data.card>
            @else
                {{-- Kartu meja, 12 per halaman. --}}
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3 wide:grid-cols-4">
                    @foreach ($meja as $m)
                        <x-owner.table-qr-card
                            :name="$m['nama']"
                            :qr="$m['qr']"
                            :link="$m['alamat']"
                            :new="$m['baru']"
                            :download-href="route('tables.qr', $m['id_meja'])"
                            :edit-click="'ubah('.$m['id_meja'].', '.\Illuminate\Support\Js::from($m['nama']).')'"
                            :delete-modal="'hapus-meja-'.$m['id_meja']"
                        />
                    @endforeach
                </div>

                <x-navigation.pagination :paginator="$meja" label="meja" />

                {{-- Konfirmasi hapus per meja. --}}
                @foreach ($meja as $m)
                    <x-overlay.confirm-dialog
                        :name="'hapus-meja-'.$m['id_meja']"
                        :title="'Hapus '.$m['nama'].'?'"
                        description="Kode QR meja ini tidak bisa dipakai lagi. Pesanan lama dari meja ini tetap tersimpan di riwayat."
                        confirm-label="Hapus Meja"
                        variant="danger"
                        :action="route('tables.destroy', $m['id_meja'])"
                        method="DELETE"
                    />
                @endforeach
            @endif
            </div>
        @endif

        {{-- T-07 Ubah Meja (modal). --}}
        <x-overlay.modal name="ubah-meja" title="Ubah Meja" :show="$galatUbah !== ''">
            <x-slot:footer>
                <x-action.button variant="secondary" x-on:click="$dispatch('close-modal', 'ubah-meja')" class="min-w-28">Batal</x-action.button>
                <x-action.button type="submit" form="form-ubah-meja" disabled-when="diubah.nama.trim() === ''" class="min-w-28">Simpan</x-action.button>
            </x-slot:footer>

            <form id="form-ubah-meja" method="POST" x-bind:action="alamatUbah.replace('__id__', diubah.id)" class="flex flex-col gap-2">
                @csrf
                @method('PUT')
                <input type="hidden" name="id_meja" x-bind:value="diubah.id">
                <x-form.input name="nomor_meja" label="Nomor atau nama meja" maxlength="50" required error="" x-model="diubah.nama" helper="Kode QR tidak berubah, jadi QR yang sudah ditempel tetap bisa dipakai." />
                <p x-show="galat !== ''" x-cloak role="alert" class="text-caption text-error-strong" x-text="galat"></p>
            </form>
        </x-overlay.modal>
    </div>

    {{-- T-07 Tambah Meja (modal): cukup isi jumlah. --}}
    <div
        x-data="{
            jumlah: @js((string) old('jumlah', '')),
            sisa: @js($sisaKuota),
            maks: @js($maksSekali),

            get angka() {
                return /^\d+$/.test(this.jumlah) ? Number(this.jumlah) : 0;
            },
            get lewatKuota() {
                return this.sisa !== null && this.angka > this.sisa;
            },
            get sah() {
                return this.angka >= 1 && this.angka <= this.maks;
            },
            // Sampai lima nama ditulis semua; lebih dari itu cukup rentangnya.
            get pratinjau() {
                if (! this.sah) return '-';
                const nama = (i) => 'Meja ' + String(@js($nomorAwal) + i).padStart(2, '0');
                return this.angka <= 5
                    ? Array.from({ length: this.angka }, (_, i) => nama(i)).join(', ')
                    : `${nama(0)} - ${nama(this.angka - 1)} (${this.angka} meja)`;
            },
        }"
    >
        <x-overlay.modal name="tambah-meja" title="Tambah Meja" :show="$errors->has('jumlah')" :focus-panel="false">
            <form id="form-tambah-meja" method="POST" action="{{ route('tables.store', $setup) }}" class="flex flex-col gap-4">
                @csrf
                <x-form.input name="jumlah" label="Jumlah meja" placeholder="Contoh: 3" suffix="meja" inputmode="numeric" autocomplete="off" x-model="jumlah" x-bind:aria-invalid="angka > maks" autofocus />

                {{-- teks sendiri: tidak ada di Figma --}}
                <p x-show="angka > maks" x-cloak role="alert" class="text-caption text-error-strong">
                    <span x-text="lewatKuota ? `Melebihi sisa kuota paket (${sisa} meja)` : `Maksimal ${maks} meja sekali tambah.`"></span>
                    <a x-show="lewatKuota" href="{{ route('subscription.index') }}" class="rounded-sm text-caption-strong text-text-link hover:underline">Ubah Paket</a>
                </p>

                <x-owner.table-add-preview expression="pratinjau">
                    Sisa kuota: {{ $sisaKuota === null ? 'tanpa batas, maks. '.$maksSekali.' sekali tambah' : \App\Support\Format::angka($sisaKuota).' meja' }}
                </x-owner.table-add-preview>
            </form>

            <x-slot:footer>
                <x-action.button variant="secondary" x-on:click="$dispatch('close-modal', 'tambah-meja')" class="min-w-28">Batal</x-action.button>
                <x-action.button form="form-tambah-meja" submit-loading disabled-when="! sah" :disabled="true" class="min-w-28">Simpan</x-action.button>
            </x-slot:footer>
        </x-overlay.modal>
    </div>

    @if ($totalMeja > 0)
        @include('owner.tables.print-qr')
    @endif
@endsection
