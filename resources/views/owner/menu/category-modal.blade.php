{{--
    T-05 modal Kelola Kategori (tambah, ubah nama, hapus) beserta dialog konfirmasi hapus.
    Disertakan owner/menu/index di luar form filter. Teks modal: teks sendiri, tidak ada di Figma. TBD: KT-116.

    Data: kategoriMenu ([['id', 'nama', 'jumlah']]), posTerhubung.
--}}
@php
    // Baris yang sedang dibuka saat halaman dimuat ulang karena galat: "tambah" atau nomor kategori.
    $dibuka = (string) old('_buka', '');
    $galat = $errors->first('nama') ?: $errors->first('kategori');
    // Batas jumlah kategori per tenant: tombol tambah mati bila sudah tercapai.
    $penuh = count($kategoriMenu) >= \App\Services\Menu\KategoriMenu::MAKS_KATEGORI;
@endphp

{{-- Modal daftar kategori. --}}
<x-overlay.modal name="kelola-kategori" title="Kelola Kategori" :show="$galat !== ''">
    <div
        x-data="{
            semua: @js($kategoriMenu),
            buka: @js($dibuka),
            nama: @js((string) old('nama', '')),
            galat: @js($galat),

            // Nama kategori asal; kosong untuk isian tambah.
            asal(id) {
                return this.semua.find((k) => String(k.id) === String(id))?.nama ?? '';
            },
            // Buka isian tambah atau ubah nama satu kategori.
            mulai(id) {
                this.buka = String(id);
                this.nama = this.asal(id);
                this.galat = '';
            },
            batal() {
                this.buka = '';
                this.nama = '';
                this.galat = '';
            },
            // Kategori lain yang namanya sama dengan isian; Simpan dimatikan dan pesan ditampilkan.
            kembar(id) {
                const kunci = this.nama.trim().toLowerCase();
                return kunci === '' ? null : this.semua.find((k) => String(k.id) !== String(id) && k.nama.toLowerCase() === kunci) ?? null;
            },
        }"
        class="flex flex-col gap-3"
    >
        {{-- Tambah kategori di atas daftar, supaya tetap terlihat bila daftarnya panjang. Tombol berubah jadi isian. --}}
        {{-- Tombol utama hanya tampil bila tidak ada isian terbuka, supaya tidak bersaing dengan Simpan. --}}
        <div x-show="buka === ''" class="flex flex-col gap-1">
            <div>
                <x-action.button icon="plus" :disabled="$penuh" x-on:click="mulai('tambah')">Tambah Kategori</x-action.button>
            </div>
            @if ($penuh)
                <p class="text-caption text-text-muted">Batas {{ \App\Services\Menu\KategoriMenu::MAKS_KATEGORI }} kategori sudah tercapai. Hapus kategori yang tidak dipakai untuk menambah.</p>
            @endif
        </div>

        <form x-show="buka === 'tambah'" x-cloak method="POST" action="{{ route('menu.categories.store') }}" class="flex flex-col gap-2">
            @csrf
            <input type="hidden" name="_buka" value="tambah">
            {{-- Isian dan dua tombol satu baris; tombol sejajar dengan dasar isian. --}}
            <div class="flex items-end gap-2">
                <div class="min-w-0 flex-1">
                    <x-form.input name="nama" id="kategori-baru-modal" label="Nama kategori" placeholder="Contoh: Dessert" maxlength="{{ \App\Services\Menu\KategoriMenu::MAKS_NAMA }}" error="" x-model="nama" />
                </div>
                <x-action.button variant="secondary" :size="44" x-on:click="batal()">Batal</x-action.button>
                <x-action.button type="submit" :size="44" disabled-when="nama.trim() === '' || kembar('tambah') !== null">Simpan</x-action.button>
            </div>
            <template x-if="kembar('tambah')">
                <p class="text-caption text-error-strong" x-text="`Kategori ${kembar('tambah').nama} sudah ada.`"></p>
            </template>
            <p x-show="galat !== '' && buka === 'tambah'" x-cloak role="alert" class="text-caption text-error-strong" x-text="galat"></p>
        </form>


        @if ($kategoriMenu === [])
            <p class="text-body-sm text-text-secondary">Belum ada kategori. Tambahkan kategori pertama, lalu pilih saat membuat menu.</p>
        @endif

        {{-- Satu baris per kategori (komponen Baris Kategori): nama dan jumlah menu, atau isian ubah nama. --}}
        <ul class="flex flex-col divide-y divide-border-default">
            @foreach ($kategoriMenu as $k)
                <x-owner.category-row :kategori="$k" />
            @endforeach
        </ul>

        @if ($posTerhubung)
            <p class="text-caption text-text-muted">Kategori dari Pawoon boleh diubah namanya. Perubahan hanya berlaku di Ordexa.</p>
        @endif
    </div>
</x-overlay.modal>

{{-- Konfirmasi hapus, hanya untuk kategori tanpa menu. --}}
@foreach ($kategoriMenu as $k)
    @if ($k['jumlah'] === 0)
        <x-overlay.confirm-dialog
            :name="'hapus-kategori-'.$k['id']"
            :title="'Hapus kategori '.$k['nama'].'?'"
            description="Kategori ini tidak punya menu. Menghapusnya tidak memengaruhi menu lain."
            confirm-label="Hapus"
            variant="danger"
            :action="route('menu.categories.destroy', $k['id'])"
            method="DELETE"
        />
    @endif
@endforeach
