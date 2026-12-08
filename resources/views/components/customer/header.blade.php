{{--
    DS/11 Customer Header (C-01), menempel di atas saat digulir.
    Slot "banner": pesanan aktif B-09. Slot "categories": chip kategori.
--}}
@props([
    'name',
    'info',
    'logo' => null,
    'historyUrl',
])

{{-- Garis bawah baru muncul setelah halaman digulir, di posisi awal tanpa garis seperti Figma. --}}
<header
    x-data="{ digulir: false }"
    x-init="digulir = window.scrollY > 0"
    x-on:scroll.window.passive="digulir = window.scrollY > 0"
    x-bind:class="digulir ? 'border-border-default' : 'border-transparent'"
    {{ $attributes->class('sticky top-0 z-10 flex flex-col gap-6 border-b bg-bg-surface pt-5 pb-4') }}
>
    {{-- Identitas usaha, meja, dan tombol riwayat. --}}
    <div class="flex items-center gap-3 px-5">
        <x-data.avatar variant="logo" :size="48" :name="$name" :src="$logo" />
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h1 class="truncate text-h4 text-text-primary">{{ $name }}</h1>
            <p class="text-caption text-text-secondary">{{ $info }}</p>
        </div>
        <x-action.icon-button icon="history" label="Riwayat Transaksi" :size="40" :href="$historyUrl" />
    </div>

    @isset($banner)
        <div class="px-5">{{ $banner }}</div>
    @endisset

    {{-- Chip kategori, digeser ke samping bila tidak muat; roda mouse di desktop ikut menggeser. --}}
    @isset($categories)
        <nav
            aria-label="Kategori menu"
            data-tanpa-scrollbar
            x-on:wheel="if ($el.scrollWidth > $el.clientWidth) { $event.preventDefault(); $el.scrollLeft += $event.deltaY + $event.deltaX; }"
            class="-my-1 flex gap-2 overflow-x-auto px-5 py-1"
        >{{ $categories }}</nav>
    @endisset
</header>
