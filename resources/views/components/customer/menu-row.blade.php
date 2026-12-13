{{--
    DS/11 Menu Row (C-01): Tersedia, Di keranjang, atau Habis.
    Mengetuk baris membuka detail item (sheet). Tombol tambah langsung memasukkan menu tanpa opsi.
    row-key diisi bila menu ini hanya satu baris di keranjang, supaya stepper bisa mengubahnya;
    bila lebih dari satu baris (pilihan berbeda), pengurangan diarahkan ke keranjang.
    stock: sisa porsi di POS (KT-117), null bila tidak dibatasi. Tombol tambah mati saat sudah tercapai.
--}}
@props([
    'menuId',
    'name',
    'description' => null,
    'price',
    'photo' => null,
    'available' => true,
    'quantity' => 0,
    'rowKey' => null,
    'hasOptions' => false,
    'stock' => null,
    'sheet',
    'tenant',
])

@php
    $cartUrl = route('customer.cart', $tenant);
@endphp

<div {{ $attributes->class('group relative flex min-h-26 w-full items-start bg-bg-surface px-5 py-3') }}>
    {{-- Foto dan keterangan; seluruh bagian ini membuka detail item. --}}
    <button type="button" class="flex min-w-0 flex-1 items-start gap-4 text-left" @disabled(! $available) x-on:click="$dispatch('open-modal', @js($sheet))">
        <x-data.menu-photo :size="80" :src="$photo" :class="$available ? '' : 'opacity-40 grayscale'" />
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span @class(['line-clamp-2 text-body-sm-strong', $available ? 'text-text-primary' : 'text-text-muted'])>{{ $name }}</span>
            {{-- Ruang di kanan supaya teks tidak tertimpa tombol atau stepper. --}}
            <span @class(['h-8', $quantity > 0 ? 'pr-28' : 'pr-12'])><span class="line-clamp-2 text-caption text-text-muted">{{ $description }}</span></span>
            <span @class(['text-body-sm-strong tabular-nums', $available ? 'text-text-primary' : 'text-text-muted'])>{{ \App\Support\Format::rupiah($price) }}</span>
        </span>
    </button>

    {{-- Pojok kanan bawah: tombol tambah, stepper, atau label Habis. --}}
    <div class="absolute right-5 bottom-3 flex flex-col items-end">
        @if ($available && $quantity > 0)
            {{-- Muncul saat porsi di keranjang sudah sebanyak stok. teks sendiri: tidak ada di Figma --}}
            @if ($stock !== null && $quantity >= $stock)
                <p class="pb-1 text-caption text-text-muted">Stok tinggal {{ $stock }}</p>
            @endif

            <div
                x-data="{
                    angka: @js($quantity),
                    awal: @js($quantity),

                    // Ubah baris keranjang bila hanya satu, selain itu tambah lewat sheet atau buka keranjang.
                    ubahJumlah(baru) {
                        if (this.$refs.ubah) {
                            this.$refs.jumlah.value = baru;
                            this.$refs.ubah.requestSubmit();
                            return;
                        }

                        this.$nextTick(() => this.angka = this.awal);

                        if (baru < this.awal) return window.location.assign(@js($cartUrl));

                        @js($hasOptions) ? this.$dispatch('open-modal', @js($sheet)) : this.$refs.tambah.requestSubmit();
                    },
                }"
            >
                <x-form.stepper
                    :value="$quantity"
                    :max="$stock === null ? 99 : min(99, $stock)"
                    :removable="$rowKey !== null"
                    :min="$rowKey !== null ? 1 : 0"
                    :label="'Jumlah '.$name"
                    x-model="angka"
                    x-on:stepper-change="ubahJumlah($event.detail.jumlah)"
                    x-on:stepper-remove="$refs.hapus.requestSubmit()"
                />

                @if ($rowKey !== null)
                    <form x-ref="ubah" method="POST" action="{{ route('customer.cart.update', [$tenant, $rowKey]) }}" hidden>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="dari" value="menu">
                        <input type="hidden" name="jumlah" x-ref="jumlah" value="{{ $quantity }}">
                    </form>
                    <form x-ref="hapus" method="POST" action="{{ route('customer.cart.destroy', [$tenant, $rowKey]) }}" hidden>
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="dari" value="menu">
                    </form>
                @elseif (! $hasOptions)
                    <form x-ref="tambah" method="POST" action="{{ route('customer.cart.store', $tenant) }}" hidden>
                        @csrf
                        <input type="hidden" name="id_menu" value="{{ $menuId }}">
                        <input type="hidden" name="jumlah" value="1">
                    </form>
                @endif
            </div>
        @elseif ($available && $hasOptions)
            <x-action.icon-button icon="plus" :label="'Tambah '.$name" x-on:click="$dispatch('open-modal', '{{ $sheet }}')" />
        @elseif ($available)
            <form method="POST" action="{{ route('customer.cart.store', $tenant) }}">
                @csrf
                <input type="hidden" name="id_menu" value="{{ $menuId }}">
                <input type="hidden" name="jumlah" value="1">
                <x-action.icon-button type="submit" icon="plus" :label="'Tambah '.$name" />
            </form>
        @else
            <x-feedback.badge color="error">Habis</x-feedback.badge>
        @endif
    </div>

    {{-- Garis pemisah mulai sejajar teks; baris terakhir tiap kategori tanpa garis. --}}
    <span aria-hidden="true" class="absolute right-5 bottom-0 left-29 h-px bg-border-default group-last:hidden"></span>
</div>
