{{--
    DS/08 Dropdown Menu (menu titik tiga, ekspor). Memakai atribut popover sehingga tidak
    terpotong tabel dan tertutup lewat Esc atau klik di luar.
    Pemicu bawaan: tombol titik tiga. Pemicu lain lewat slot "trigger"; beri
    popovertarget="{id}" pada tombolnya (id wajib diisi).
--}}
@props([
    'id' => null,
    'label' => 'Menu aksi',
])

@php
    $id ??= 'menu-'.\Illuminate\Support\Str::random(8);
@endphp

<div
    x-data="{
        // Letakkan menu di dekat tombolnya tanpa keluar dari layar.
        posisikan(event) {
            if (event.newState !== 'open') return;
            const menu = this.$refs.menu;
            const pemicu = this.$root.querySelector('[popovertarget]').getBoundingClientRect();
            const kiri = Math.max(8, Math.min(pemicu.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8));
            const bawah = pemicu.bottom + 4;
            const atas = bawah + menu.offsetHeight > window.innerHeight - 8 ? pemicu.top - menu.offsetHeight - 4 : bawah;
            menu.style.left = `${kiri}px`;
            menu.style.top = `${Math.max(8, atas)}px`;
            menu.querySelector('[role=menuitem]')?.focus();
        },

        // Tutup menu bila sedang terbuka.
        tutup() {
            if (this.$refs.menu.matches(':popover-open')) this.$refs.menu.hidePopover();
        },

        // Pindah antar pilihan dengan tombol panah.
        geser(arah) {
            const butir = [...this.$refs.menu.querySelectorAll('[role=menuitem]')];
            const posisi = butir.indexOf(document.activeElement);
            butir[(posisi + arah + butir.length) % butir.length]?.focus();
        },
    }"
    x-on:scroll.window.passive="tutup()"
    x-on:resize.window="tutup()"
    {{ $attributes->class('inline-flex') }}
>
    {{-- Tombol pembuka menu. --}}
    @isset($trigger)
        {{ $trigger }}
    @else
        <x-action.icon-button icon="ellipsis" :label="$label" popovertarget="{{ $id }}" aria-haspopup="menu" />
    @endisset

    <div
        id="{{ $id }}"
        x-ref="menu"
        popover="auto"
        role="menu"
        aria-label="{{ $label }}"
        x-on:toggle="posisikan($event)"
        x-on:click="if ($event.target.closest('[role=menuitem]')) tutup()"
        x-on:keydown.down.prevent="geser(1)"
        x-on:keydown.up.prevent="geser(-1)"
        class="fixed inset-auto m-0 min-w-52 rounded-md border border-border-default bg-bg-surface p-1 text-left shadow-md"
    >
        {{ $slot }}
    </div>
</div>
