{{-- DS/14 Panel Auth: panel kiri halaman daftar (P-02, P-03). --}}
@props([
    'headline' => 'Daftarkan usahamu dalam dua langkah',
    'points' => [
        'Menu QR untuk setiap meja',
        'Pesanan langsung masuk ke POS Pawoon',
        'Laporan penjualan harian',
    ],
    'copyright' => '© 2026 Ordexa',
])

<aside {{ $attributes->class('flex min-h-full w-full flex-col items-start justify-between gap-8 bg-bg-background px-16 py-12') }}>
    {{-- Logo. --}}
    <a href="{{ url('/') }}" class="rounded-sm">
        <x-navigation.logo />
    </a>

    {{-- Judul dan poin keunggulan. --}}
    <div class="flex max-w-108 flex-col gap-6">
        <p class="text-h2 text-text-primary">{{ $headline }}</p>
        <ul class="flex flex-col gap-3">
            @foreach ($points as $point)
                <x-public.check-point>{{ $point }}</x-public.check-point>
            @endforeach
        </ul>
    </div>

    {{-- Hak cipta. --}}
    <p class="text-caption text-text-muted">{{ $copyright }}</p>
</aside>
