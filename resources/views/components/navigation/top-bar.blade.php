{{--
    DS/08 Top Bar. Owner memiliki lonceng (T-15), Super Admin tidak dan sisi kirinya kosong (tanpa teks panel, 10 Des 2026). Tanpa dropdown akun.
    Di bawah lg tombol burger mengirim event "toggle-sidebar".
    penanda: sisa masa aktif dari App\Support\PenandaLangganan (masa coba atau paket berbayar), tampil di sisi kiri (tidak ada di Figma awal, 11-12 Des 2026).
    Panel notifikasi dikirim lewat slot "notifications" (id "notification-panel").
--}}
@props([
    'role' => 'owner',
    'userName',
    'hasNewNotification' => false,
    'penanda' => null,
])

@php
    $isSuperAdmin = $role === 'super-admin';
@endphp

<header {{ $attributes->class('flex h-topbar-height w-full shrink-0 items-center justify-between gap-4 border-b border-border-default bg-bg-surface px-4 lg:px-page-padding') }}>
    {{-- Sisi kiri: tombol buka menu di layar sempit dan penanda sisa masa aktif. --}}
    <div class="flex min-w-0 items-center gap-3">
        <x-action.icon-button icon="menu" label="Buka menu" variant="ghost" :size="40" class="lg:hidden" x-data x-on:click="$dispatch('toggle-sidebar')" />

        {{-- Sisa masa aktif dan ajakannya (tombol hanya bila perlu). Di ponsel cukup sisa waktunya, seluruhnya bisa ditekan. --}}
        @if ($penanda)
            <a href="{{ $penanda['tautan'] }}" class="rounded-full md:hidden">
                <x-feedback.badge :color="$penanda['warna']">{{ $penanda['singkat'] }}</x-feedback.badge>
            </a>
            {{-- Satu kartu berisi teks dan tombol. Warnanya abu muda dengan teks gelap, lalu kuning saat hampir habis dan merah saat masa tenggang atau berakhir. --}}
            <div @class([
                'hidden min-w-0 items-center gap-3 rounded-lg border pl-3 md:flex',
                // Dengan tombol kartu lebih rapat di kanan; tanpa tombol tingginya disamakan.
                'py-1 pr-1' => $penanda['label'],
                'py-2 pr-3' => ! $penanda['label'],
                'border-border-default bg-bg-hover text-text-primary' => $penanda['warna'] === 'neutral',
                'border-warning-border bg-warning-subtle text-warning-strong' => $penanda['warna'] === 'warning',
                'border-error-border bg-error-subtle text-error-strong' => $penanda['warna'] === 'error',
            ])>
                <span class="truncate text-body-sm">{{ Str::before($penanda['teks'], $penanda['tebal']) }}<span class="text-body-sm-strong">{{ $penanda['tebal'] }}</span>{{ Str::after($penanda['teks'], $penanda['tebal']) }}</span>
                @if ($penanda['label'])
                    <x-action.button variant="secondary" :size="28" :href="$penanda['tautan']" class="shrink-0">{{ $penanda['label'] }}</x-action.button>
                @endif
            </div>
        @endif
    </div>

    <div class="flex items-center gap-4">
        {{-- Lonceng notifikasi khusus Owner. --}}
        @unless ($isSuperAdmin)
            <x-navigation.notification-button :has-new="$hasNewNotification" popovertarget="notification-panel" />
            {{ $notifications ?? '' }}
            <span class="h-6 w-px bg-border-default" aria-hidden="true"></span>
        @endunless

        {{-- Avatar, nama, dan peran. --}}
        <div class="flex items-center gap-3">
            <x-data.avatar :name="$userName" :size="32" />
            <div class="hidden flex-col sm:flex">
                <span class="text-body-sm-strong text-text-primary">{{ $userName }}</span>
                <span class="text-caption text-text-muted">{{ $isSuperAdmin ? 'Super Admin' : 'Pemilik' }}</span>
            </div>
        </div>
    </div>
</header>
