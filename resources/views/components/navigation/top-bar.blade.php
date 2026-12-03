{{--
    DS/08 Top Bar. Owner memiliki lonceng (T-15), Super Admin tidak. Tanpa dropdown akun.
    Di bawah lg tombol burger mengirim event "toggle-sidebar".
    Panel notifikasi dikirim lewat slot "notifications" (id "notification-panel").
--}}
@props([
    'role' => 'owner',
    'userName',
    'hasNewNotification' => false,
])

@php
    $isSuperAdmin = $role === 'super-admin';
@endphp

<header {{ $attributes->class('flex h-topbar-height w-full shrink-0 items-center justify-between gap-4 border-b border-border-default bg-bg-surface px-4 lg:px-page-padding') }}>
    {{-- Sisi kiri: tombol buka menu di layar sempit. --}}
    <div class="flex min-w-0 items-center gap-3">
        <x-action.icon-button icon="menu" label="Buka menu" variant="ghost" :size="40" class="lg:hidden" x-data x-on:click="$dispatch('toggle-sidebar')" />
        @if ($isSuperAdmin)
            <p class="truncate text-body-sm-strong text-text-primary">Panel Super Admin</p>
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
