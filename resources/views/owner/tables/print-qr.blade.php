{{--
    T-08 Cetak Kode QR, modal di atas T-07. "Unduh PDF" mengunduh, "Cetak" membuka PDF di tab baru.

    Data: semuaMeja (id => nama), totalMeja, namaUsaha.
--}}
<div
    x-data="{
        cakupan: 'semua',
        terpilih: [],
        isi: { nama_usaha: true, nomor_meja: true, petunjuk: true },
        semua: @js(collect($semuaMeja)->map(fn ($nama, $id) => ['id' => $id, 'nama' => $nama])->values()),
        alamatQr: @js(route('tables.qr', ['meja' => '__id__'])),

        // Meja yang akan tercetak, urut sama dengan PDF.
        get dicetak() {
            return this.cakupan === 'semua' ? this.semua : this.semua.filter((m) => this.terpilih.includes(String(m.id)));
        },
        // Lembar pratinjau; empat kartu per lembar, sama dengan PDF. Lembar aktif menyesuaikan bila meja dikurangi.
        lembar: 1,
        get jumlahLembar() {
            return Math.ceil(this.dicetak.length / 4);
        },
        get lembarAktif() {
            return Math.max(1, Math.min(this.lembar, this.jumlahLembar));
        },
        // Empat kotak satu lembar, null untuk kotak yang kosong.
        get kartuLembar() {
            const awal = (this.lembarAktif - 1) * 4;
            return [0, 1, 2, 3].map((i) => this.dicetak[awal + i] ?? null);
        },
        // Pemberitahuan sesudah unduhan dimulai, lalu modal ditutup.
        diunduh() {
            const jumlah = this.dicetak.length;
            setTimeout(() => {
                this.$dispatch('close-modal', 'cetak-qr');
                this.$dispatch('toast', { variant: 'success', message: `QR ${jumlah} meja diunduh sebagai PDF` });
            });
        },
    }"
>
    <x-overlay.modal name="cetak-qr" title="Cetak Kode QR" :size="720">
        <form id="form-cetak" method="GET" action="{{ route('tables.print') }}" class="grid gap-6 md:grid-cols-2">
            {{-- Pilihan meja, ukuran, dan isi kartu. --}}
            <div class="flex flex-col gap-5">
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-label text-text-primary">Meja yang dicetak</legend>
                    <x-form.radio name="cakupan" value="semua" :label="'Semua meja ('.$totalMeja.')'" x-model="cakupan" :checked="true" />
                    <x-form.radio name="cakupan" value="pilih" label="Pilih meja tertentu" x-model="cakupan" />
                    <div x-show="cakupan === 'pilih'" x-cloak class="grid max-h-45 grid-cols-2 gap-2 overflow-y-auto rounded-md border border-border-default p-3">
                        @foreach ($semuaMeja as $id => $nama)
                            <x-form.checkbox name="meja[]" :value="$id" :label="$nama" x-model="terpilih" x-bind:disabled="cakupan !== 'pilih'" />
                        @endforeach
                    </div>
                </fieldset>

                {{-- Baru ada satu ukuran. TBD: KT-58. --}}
                <x-form.select name="ukuran" label="Ukuran cetak" :options="['a6' => 'Kartu A6 · 4 kartu per lembar A4']" selected="a6" />

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-label text-text-primary">Isi kartu</legend>
                    @foreach (['nama_usaha' => 'Nama usaha', 'nomor_meja' => 'Nomor meja', 'petunjuk' => 'Petunjuk scan untuk pelanggan'] as $kunci => $teks)
                        <input type="hidden" name="{{ $kunci }}" value="0">
                        <x-form.checkbox :name="$kunci" :label="$teks" :checked="true" x-model="isi.{{ $kunci }}" />
                    @endforeach
                </fieldset>
            </div>

            {{-- Pratinjau per lembar A4, susunannya sama dengan PDF: 2 x 2 kartu dengan garis potong. --}}
            <div class="flex min-h-75 flex-col items-center gap-3 rounded-lg bg-bg-surface-hover p-3">
                <p class="self-start text-caption text-text-muted">Pratinjau</p>
                <div class="grid aspect-210/297 w-64 grid-cols-2 grid-rows-2 border border-border-default bg-bg-surface" x-show="dicetak.length > 0">
                    <template x-for="(m, i) in kartuLembar" x-bind:key="i">
                        <div class="flex min-w-0 flex-col items-center justify-center gap-1 border-border-strong px-2 text-center" x-bind:class="{ 'border-r': i % 2 === 0, 'border-b': i < 2 }">
                            <template x-if="m">
                                <div class="contents">
                                    <p x-show="isi.nama_usaha" class="w-full truncate text-caption-strong text-text-primary">{{ $namaUsaha }}</p>
                                    <img x-bind:src="alamatQr.replace('__id__', m.id)" x-bind:alt="`Kode QR ${m.nama}`" class="size-18">
                                    <p x-show="isi.nomor_meja" class="w-full truncate text-body-sm-strong text-text-primary" x-text="m.nama"></p>
                                    <p x-show="isi.petunjuk" class="text-caption text-text-muted">Scan untuk lihat menu &amp; pesan</p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
                {{-- Pindah lembar, hanya bila lebih dari satu. teks sendiri: tidak ada di Figma --}}
                <div class="flex items-center gap-3" x-show="jumlahLembar > 1">
                    <x-action.icon-button icon="chevron-left" label="Lembar sebelumnya" x-on:click="lembar = lembarAktif - 1" x-bind:disabled="lembarAktif === 1" />
                    <p class="text-body-sm text-text-primary tabular-nums" aria-live="polite" x-text="`Lembar ${lembarAktif} dari ${jumlahLembar}`"></p>
                    <x-action.icon-button icon="chevron-right" label="Lembar berikutnya" x-on:click="lembar = lembarAktif + 1" x-bind:disabled="lembarAktif === jumlahLembar" />
                </div>
                <p class="text-caption text-text-muted tabular-nums" x-show="dicetak.length > 0" x-text="`${dicetak.length} kartu · ${jumlahLembar} lembar A4`"></p>
                <p class="my-auto text-body-sm text-text-secondary" x-show="dicetak.length === 0" x-cloak>Pilih minimal satu meja.</p>
            </div>
        </form>

        <x-slot:footer>
            <x-action.button variant="secondary" x-on:click="$dispatch('close-modal', 'cetak-qr')" class="min-w-28">Batal</x-action.button>
            <x-action.button variant="secondary" type="submit" icon="download" form="form-cetak" name="unduh" value="1" disabled-when="dicetak.length === 0" x-on:click="diunduh()">Unduh PDF</x-action.button>
            <x-action.button type="submit" icon="printer" form="form-cetak" name="unduh" value="0" formtarget="_blank" disabled-when="dicetak.length === 0">Cetak</x-action.button>
        </x-slot:footer>
    </x-overlay.modal>
</div>
