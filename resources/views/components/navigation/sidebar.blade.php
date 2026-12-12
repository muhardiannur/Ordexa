{{--
    DS/08 Sidebar. role: owner atau super-admin. Menu: docs/struktur-kode.md 3.
    Bagian bawah Owner: Akun Saya (T-16), garis, lalu Keluar; Super Admin hanya garis dan Keluar.
    logout-action: URL tujuan form Keluar (POST).
--}}
@props([
    'role' => 'owner',
    'infoName' => null,
    'infoDescription' => null,
    // Bagian awal keterangan yang diberi warna primary, dipakai selama masa coba gratis.
    'highlightInfo' => null,
    'logoutAction' => null,
    // Menu Laporan disembunyikan bila paket tidak punya laporan_penjualan (KT-10).
    'showReports' => true,
])

@php
    // Menu berbeda untuk Owner dan Super Admin.
    $isSuperAdmin = $role === 'super-admin';

    // [label, ikon, path, pola aktif]
    $items = $isSuperAdmin
        ? [
            ['Ringkasan', 'layout-dashboard', '/admin', ['admin']],
            ['Tenant', 'building-2', '/admin/tenant', ['admin/tenant', 'admin/tenant/*']],
            ['Paket Langganan', 'layers', '/admin/paket', ['admin/paket', 'admin/paket/*']],
        ]
        : [
            ['Ringkasan', 'layout-dashboard', '/dashboard', ['dashboard']],
            ['Pesanan', 'receipt', '/dashboard/pesanan', ['dashboard/pesanan', 'dashboard/pesanan/*']],
            ['Menu', 'utensils', '/dashboard/menu', ['dashboard/menu', 'dashboard/menu/*']],
            ['Meja & QR', 'qr-code', '/dashboard/meja', ['dashboard/meja', 'dashboard/meja/*']],
            ['Laporan', 'chart-column', '/dashboard/laporan', ['dashboard/laporan', 'dashboard/laporan/*']],
            ['Pengaturan POS Kasir', 'plug', '/dashboard/pos', ['dashboard/pos', 'dashboard/pos/*']],
            ['Profil Usaha', 'store', '/dashboard/profil', ['dashboard/profil', 'dashboard/profil/*']],
            ['Langganan', 'credit-card', '/dashboard/langganan', ['dashboard/langganan', 'dashboard/langganan/*']],
        ];

    if (! $showReports) {
        $items = array_values(array_filter($items, fn (array $item): bool => $item[2] !== '/dashboard/laporan'));
    }

    if ($isSuperAdmin) {
        $infoName ??= 'Super Admin';
        $infoDescription ??= 'Pengelola platform';
    }

    $logoutAction ??= \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('/keluar');
@endphp

<aside {{ $attributes->class('flex h-full w-sidebar-width shrink-0 flex-col gap-6 border-r border-border-default bg-bg-surface px-4 py-6') }}>
    <x-navigation.logo class="self-start" />

    {{-- Kartu nama usaha atau peran. --}}
    @if ($infoName)
        <div class="flex min-h-14 flex-col justify-center gap-0.5 rounded-md bg-bg-surface-hover px-3 py-2">
            <p class="truncate text-body-sm-strong text-text-primary">{{ $infoName }}</p>
            @if ($infoDescription)
                <p class="truncate text-caption text-text-muted">@if ($highlightInfo)<span class="text-primary-strong">{{ $highlightInfo }}</span>@endif{{ $highlightInfo ? Str::after($infoDescription, $highlightInfo) : $infoDescription }}</p>
            @endif
        </div>
    @endif

    {{-- Daftar menu; yang sedang dibuka disorot. --}}
    <nav aria-label="Menu utama" class="-m-1 flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto p-1">
        @foreach ($items as [$itemLabel, $icon, $path, $patterns])
            <x-navigation.nav-item :icon="$icon" :href="url($path)" :active="request()->is(...$patterns)" class="shrink-0">
                {{ $itemLabel }}
            </x-navigation.nav-item>
        @endforeach
    </nav>

    {{-- Bagian bawah: Akun Saya (T-16, khusus Owner), garis, lalu tombol Keluar terpisah. --}}
    <div class="flex flex-col gap-3">
        @unless ($isSuperAdmin)
            <x-navigation.nav-item icon="user" :href="url('/dashboard/akun')" :active="request()->is('dashboard/akun', 'dashboard/akun/*')">Akun Saya</x-navigation.nav-item>
        @endunless

        <form method="POST" action="{{ $logoutAction }}" class="border-t border-border-default pt-3">
            @csrf
            <x-navigation.nav-item icon="log-out" type="submit">Keluar</x-navigation.nav-item>
        </form>
    </div>
</aside>
