{{--
    S-04 isi drawer Buat Paket dan Ubah Paket (satu form dipakai keduanya).
    Data: $nama (name drawer), $paket (baris paket atau null), $action, $method.
    Field "_drawer" menandai drawer mana yang galat supaya hanya itu yang terbuka lagi.
--}}
@php
    // Nilai awal: isian lama setelah galat, lalu data paket, lalu kosong.
    $ini = old('_drawer') === $nama;
    $nilai = fn (string $k, $bawaan = null) => $ini ? old($k, $bawaan) : $bawaan;
    $menuTanpa = $ini ? ! filled(old('maks_menu')) : ($paket !== null && $paket['maks_menu'] === null);
    $mejaTanpa = $ini ? ! filled(old('maks_meja')) : ($paket !== null && $paket['maks_meja'] === null);

    // Isian lama hanya untuk drawer yang galat; drawer lain dirender tanpa isian lama supaya tidak ikut terisi.
    $isianLama = null;
    if (! $ini && session()->hasOldInput()) {
        $isianLama = session()->get('_old_input');
        session()->put('_old_input', []);
    }
@endphp

<form id="form-{{ $nama }}" method="POST" action="{{ $action }}" class="flex flex-col gap-5" x-data="{ menuTanpa: @js($menuTanpa), mejaTanpa: @js($mejaTanpa) }">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <input type="hidden" name="_drawer" value="{{ $nama }}">
    {{-- Bendera populer tidak ada di Figma; nilai lama dibawa supaya tidak hilang saat paket diubah. --}}
    <input type="hidden" name="populer" value="{{ $paket !== null && $paket['populer'] ? 1 : 0 }}">

    <x-form.input name="nama_paket" label="Nama paket" size="44" :value="$nilai('nama_paket', $paket['nama'] ?? null)" :error="$ini ? $errors->first('nama_paket') : ''" />

    {{-- Harga dan durasi berdampingan. --}}
    <div class="grid grid-cols-2 gap-4">
        <x-form.input name="harga" label="Harga per bulan" size="44" prefix="Rp" type="number" min="1" :value="$nilai('harga', $paket['harga'] ?? null)" :error="$ini ? $errors->first('harga') : ''" />
        <x-form.select name="durasi" label="Durasi" :options="[1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan']" :selected="$nilai('durasi', $paket['durasi'] ?? 1)" :error="$ini ? $errors->first('durasi') : ''" />
    </div>

    <x-form.textarea name="deskripsi" label="Deskripsi" tag="Opsional" :maxlength="255" :value="$paket['deskripsi'] ?? null" />

    {{-- Batas fitur: maksimal menu dan meja, atau tanpa batas. --}}
    <div class="flex flex-col gap-4 border-t border-border-default pt-5">
        <div class="flex flex-col gap-1">
            <h3 class="text-h4 text-text-primary">Batas fitur</h3>
            <p class="text-caption text-text-muted">Berlaku untuk setiap tenant yang memakai paket ini.</p>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="flex items-end gap-3">
                <div class="min-w-0 flex-1">
                    <x-form.input name="maks_menu" label="Maks. menu" size="44" type="number" min="1" :value="$nilai('maks_menu', $paket['maks_menu'] ?? null)" :error="$ini ? $errors->first('maks_menu') : ''" x-bind:disabled="menuTanpa" />
                </div>
                <x-form.checkbox label="Tanpa batas" wrapper-class="h-11 shrink-0" x-model="menuTanpa" />
            </div>
            <div class="flex items-end gap-3">
                <div class="min-w-0 flex-1">
                    <x-form.input name="maks_meja" label="Maks. meja" size="44" type="number" min="1" :value="$nilai('maks_meja', $paket['maks_meja'] ?? null)" :error="$ini ? $errors->first('maks_meja') : ''" x-bind:disabled="mejaTanpa" />
                </div>
                <x-form.checkbox label="Tanpa batas" wrapper-class="h-11 shrink-0" x-model="mejaTanpa" />
            </div>
        </div>

        {{-- Fitur yang disertakan; Integrasi POS selalu termasuk, jadi tanpa saklar (KT-10). --}}
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between rounded-lg border border-border-default px-4 py-3">
                <x-form.toggle name="laporan_penjualan" label="Laporan penjualan" :checked="(bool) $nilai('laporan_penjualan', $paket['laporan_penjualan'] ?? false)" />
            </div>
            <div class="flex items-center justify-between rounded-lg border border-border-default px-4 py-3">
                <x-form.toggle name="ekspor" label="Ekspor laporan CSV/Excel" :checked="(bool) $nilai('ekspor', $paket['ekspor'] ?? false)" />
            </div>
        </div>
    </div>
</form>

{{-- Kembalikan isian lama untuk drawer berikutnya. --}}
@php
    if ($isianLama !== null) {
        session()->put('_old_input', $isianLama);
    }
@endphp
