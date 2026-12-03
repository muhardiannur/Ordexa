{{--
    DS/06 Stepper. size 32 (daftar, keranjang) atau 48 (detail item).
    Pada jumlah minimum: bila removable, tombol kurang menjadi hapus dan mengirim event
    "stepper-remove"; bila tidak, tombol kurang nonaktif.
    Bisa diikat dari induk lewat x-model; perubahan juga mengirim event "stepper-change".
--}}
@props([
    'name' => null,
    'value' => 1,
    'min' => 1,
    'max' => 99,
    'size' => 32,
    'removable' => false,
    'label' => 'Jumlah',
])

@php
    $isSmall = (int) $size === 32;
    $button = $isSmall
        ? 'relative flex size-8 items-center justify-center rounded-full pointer-coarse:after:absolute pointer-coarse:after:-inset-1.5'
        : 'flex h-full w-10 items-center justify-center rounded-full';
    $iconSize = $isSmall ? 16 : 20;
@endphp

<div
    x-data="{
        jumlah: @js((int) $value),
        min: @js((int) $min),
        maks: @js((int) $max),
        bisaHapus: @js((bool) $removable),

        // Kurangi jumlah, atau minta hapus item bila sudah minimum.
        kurang() {
            if (this.jumlah > this.min) {
                this.jumlah--;
                this.$nextTick(() => this.$dispatch('stepper-change', { jumlah: this.jumlah }));
            } else if (this.bisaHapus) {
                this.$dispatch('stepper-remove');
            }
        },

        // Tambah jumlah sampai batas maksimal.
        tambah() {
            if (this.jumlah < this.maks) {
                this.jumlah++;
                this.$nextTick(() => this.$dispatch('stepper-change', { jumlah: this.jumlah }));
            }
        },
    }"
    x-modelable="jumlah"
    role="group"
    aria-label="{{ $label }}"
    {{ $attributes->class([
        'inline-flex items-center justify-between rounded-full border border-border-default bg-bg-surface',
        'h-8 w-26' => $isSmall,
        'h-12 w-30' => ! $isSmall,
    ]) }}
>
    {{-- Tombol kurang atau hapus. --}}
    <button
        type="button"
        class="{{ $button }} disabled:opacity-50"
        x-on:click="kurang()"
        x-bind:disabled="jumlah <= min && ! bisaHapus"
        x-bind:aria-label="jumlah <= min && bisaHapus ? 'Hapus item' : 'Kurangi jumlah'"
        aria-label="Kurangi jumlah"
    >
        <span x-show="jumlah <= min && bisaHapus" x-cloak class="contents">
            <x-icon name="trash-2" :size="$iconSize" class="text-icon-error" />
        </span>
        <span x-show="! (jumlah <= min && bisaHapus)" class="contents">
            <x-icon name="minus" :size="$iconSize" class="text-icon-primary" />
        </span>
    </button>

    {{-- Angka jumlah. --}}
    <span
        @class(['text-text-primary tabular-nums', 'text-body-sm-strong' => $isSmall, 'text-body-strong' => ! $isSmall])
        aria-live="polite"
        x-text="jumlah"
    >{{ (int) $value }}</span>

    {{-- Tombol tambah. --}}
    <button
        type="button"
        class="{{ $button }} disabled:opacity-50"
        x-on:click="tambah()"
        x-bind:disabled="jumlah >= maks"
        aria-label="Tambah jumlah"
    >
        <x-icon name="plus" :size="$iconSize" class="text-icon-primary" />
    </button>

    {{-- Nilai ikut terkirim bila dipakai di form. --}}
    @if ($name)
        <input type="hidden" name="{{ $name }}" value="{{ (int) $value }}" x-bind:value="jumlah">
    @endif
</div>
