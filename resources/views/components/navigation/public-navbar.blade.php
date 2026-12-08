{{--
    DS/08 Navbar Publik (P-01), tinggi 72. Figma hanya menggambar desktop; di bawah lg
    tautan bagian disembunyikan, tombol Masuk dan Daftar tetap tampil.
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

<header {{ $attributes->class('flex h-navbar-height w-full items-center justify-between gap-4 border-b border-border-default bg-bg-surface px-4 sm:gap-6 sm:px-8 xl:px-20') }}>
    {{-- Di bawah 400px logo lengkap tidak muat bersama dua tombol: pakai Mark. --}}
    <a href="{{ url('/') }}" class="shrink-0 rounded-sm">
        <x-navigation.logo class="hidden xs:block" />
        <x-navigation.logo variant="mark" class="xs:hidden" />
    </a>

    {{-- Menu bagian, hanya di layar lebar. --}}
    <nav aria-label="Bagian halaman" class="hidden items-center gap-8 lg:flex">
        @foreach ($links as $href => $text)
            <a href="{{ url('/').$href }}" class="rounded-sm text-label text-text-secondary hover:text-text-primary">{{ $text }}</a>
        @endforeach
    </nav>

    {{-- Tamu: Masuk dan Daftar. Sudah masuk: langsung ke dasbor sesuai peran. --}}
    <div class="flex items-center gap-1 sm:gap-3">
        @auth
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-action.button :href="\App\Support\LoginAccess::home(auth()->user())">Buka Dasbor</x-action.button>
        @else
            <x-action.button variant="ghost" :href="url('/masuk')">Masuk</x-action.button>
            <x-action.button :href="url('/daftar')">Daftar Sekarang</x-action.button>
        @endauth
    </div>
</header>
