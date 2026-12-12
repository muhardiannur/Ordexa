{{--
    DS/08 Navbar Publik (P-01), tinggi 72. Figma hanya menggambar desktop; di bawah lg
    tautan bagian dan tombol Masuk/Daftar pindah ke menu hamburger.
    Bila sudah masuk, kedua tombol diganti satu tombol Buka Dasbor.
--}}
@php
    // Tautan menuju bagian di landing page.
    $links = [
        '#cara-kerja' => 'Cara Kerja',
        '#fitur' => 'Fitur',
        '#integrasi-pos' => 'Integrasi POS',
        '#harga' => 'Harga',
        '#faq' => 'FAQ',
    ];
@endphp

{{-- teks sendiri: tidak ada di Figma (menu mobile) --}}
<header x-data="{ buka: false }" x-effect="document.documentElement.classList.toggle('overflow-hidden', buka)" x-on:keydown.escape.window="buka = false" {{ $attributes->class('relative z-40 h-navbar-height w-full border-b border-border-default bg-bg-surface px-4 max-lg:sticky max-lg:top-0 sm:px-8') }}>
    {{-- Isi navbar dibatasi selebar konten section lain supaya sisi kiri dan kanannya sejajar. --}}
    <div class="mx-auto flex h-full w-full max-w-max-content-width items-center justify-between gap-4 sm:gap-6">
        {{-- Logo lengkap di semua ukuran, karena di layar kecil navbar hanya berisi logo dan hamburger. --}}
        <a href="{{ url('/') }}" class="shrink-0 rounded-sm">
            <x-navigation.logo />
        </a>

        {{-- Menu bagian, hanya di layar lebar. --}}
        <nav aria-label="Bagian halaman" class="hidden items-center gap-8 lg:flex">
            @foreach ($links as $href => $text)
                <a href="{{ url('/').$href }}" class="rounded-sm text-label text-text-secondary hover:text-text-primary">{{ $text }}</a>
            @endforeach
        </nav>

        {{-- Tamu: Masuk dan Daftar. Sudah masuk: langsung ke dasbor sesuai peran. Hanya di lg ke atas. --}}
        <div class="hidden items-center gap-3 lg:flex">
            @auth
                {{-- teks sendiri: tidak ada di Figma --}}
                <x-action.button :href="\App\Support\LoginAccess::home(auth()->user())">Buka Dasbor</x-action.button>
            @else
                <x-action.button variant="ghost" :href="url('/masuk')">Masuk</x-action.button>
                <x-action.button :href="url('/daftar')">Daftar Sekarang</x-action.button>
            @endauth
        </div>

        {{-- Tombol hamburger, hanya di bawah lg. --}}
        <div class="lg:hidden">
            <x-action.icon-button icon="menu" label="Buka menu" variant="ghost" :size="40" x-show="! buka" x-on:click="buka = true" />
            <x-action.icon-button icon="x" label="Tutup menu" variant="ghost" :size="40" x-cloak x-show="buka" x-on:click="buka = false" />
        </div>
    </div>

    {{-- Latar gelap di bawah navbar supaya panel menu terlihat jelas, klik untuk menutup. --}}
    <x-overlay.scrim x-cloak x-show="buka" x-transition.opacity.duration.200ms x-on:click="buka = false" class="fixed! top-navbar-height! z-30 lg:hidden" />

    {{-- Panel tautan bagian untuk layar kecil, turun dari navbar, tertutup otomatis saat tautan dipilih. --}}
    <nav aria-label="Bagian halaman" x-cloak x-show="buka"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-2 opacity-0"
        class="absolute inset-x-0 top-full z-40 flex flex-col border-b border-border-default bg-bg-surface px-4 pb-4 shadow-lg sm:px-8 lg:hidden">
        <div class="flex flex-col py-2">
            @foreach ($links as $href => $text)
                <a href="{{ url('/').$href }}" x-on:click="buka = false" class="rounded-sm py-3 text-body text-text-primary hover:bg-bg-hover">{{ $text }}</a>
            @endforeach
        </div>

        {{-- Tombol Masuk dan Daftar ikut pindah ke panel di layar kecil. --}}
        <div class="flex flex-col gap-3 border-t border-border-default pt-4">
            @auth
                <x-action.button :href="\App\Support\LoginAccess::home(auth()->user())">Buka Dasbor</x-action.button>
            @else
                <x-action.button :href="url('/daftar')">Daftar Sekarang</x-action.button>
                <x-action.button variant="secondary" :href="url('/masuk')">Masuk</x-action.button>
            @endauth
        </div>
    </nav>
</header>
