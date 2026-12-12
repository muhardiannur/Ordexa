{{--
    DS/14 Footer Publik (P-01). Figma hanya menggambar desktop; di bawah lg kolom menumpuk.
    TBD: KT-77 halaman Syarat & Ketentuan dan Kebijakan Privasi belum ada, jadi belum bertautan.
--}}
@props([
    'tagline' => 'Pemesanan lewat QR meja untuk usaha F&B pengguna POS Pawoon.',
    'copyright' => '© 2026 Ordexa · Yogyakarta, Indonesia',
])

@php
    // judul kolom => [teks => href atau null]
    $columns = [
        'Produk' => [
            'Cara Kerja' => url('/').'#cara-kerja',
            'Fitur' => url('/').'#fitur',
            'Harga' => url('/').'#harga',
        ],
        'Bantuan' => [
            'FAQ' => url('/').'#faq',
            // Membuka tulis email Gmail di tab baru, jadi tidak bergantung aplikasi email di komputer.
            'Hubungi Kami' => 'https://mail.google.com/mail/?view=cm&fs=1&to=ordexaid@gmail.com',
        ],
        'Legal' => [
            'Syarat & Ketentuan' => null,
            'Kebijakan Privasi' => null,
        ],
    ];
@endphp

<footer {{ $attributes->class('w-full border-t border-border-default bg-bg-surface px-4 py-16 sm:px-8') }}>
    {{-- Isi footer dibatasi selebar konten section lain supaya sisi kiri dan kanannya sejajar. --}}
    <div class="mx-auto flex w-full max-w-max-content-width flex-col gap-10 lg:flex-row lg:gap-16">
        {{-- Logo dan keterangan singkat. --}}
        <div class="flex min-w-0 flex-1 flex-col items-start gap-3">
            <x-navigation.logo />
            <p class="max-w-80 text-body-sm text-text-secondary">{{ $tagline }}</p>
            <p class="text-caption text-text-muted">{{ $copyright }}</p>
        </div>

        {{-- Kolom tautan. --}}
        <div class="flex flex-col gap-8 sm:flex-row sm:gap-16">
            @foreach ($columns as $heading => $items)
                <div class="flex w-40 flex-col items-start gap-3">
                    <p class="text-body-sm-strong text-text-primary">{{ $heading }}</p>
                    <ul class="flex flex-col items-start gap-3">
                        @foreach ($items as $text => $href)
                            <li class="text-body-sm text-text-secondary">
                                @if ($href)
                                    <a href="{{ $href }}" @if (str_starts_with($href, 'https://mail.google.com')) target="_blank" rel="noopener" title="ordexaid@gmail.com" @endif class="rounded-sm hover:text-text-primary">{{ $text }}</a>
                                @else
                                    {{ $text }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</footer>
