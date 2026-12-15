{{--
    DS/07 Banner (B-03 s.d. B-09). Tidak bisa ditutup. Tingkat Info memakai neutral.
    Aksi: action-label + action-href (tautan), action-form (id form yang dikirim), atau action-sheet (nama bottom sheet),
    atau slot "action". Aksi berwarna default di semua varian.
--}}
@props([
    'color' => 'neutral',
    'icon' => true,
    'actionLabel' => null,
    'actionHref' => null,
    'actionForm' => null,
    'actionSheet' => null,
])

@php
    // Warna dan ikon per tingkat banner.
    [$box, $iconName, $iconClass] = [
        'neutral' => ['border-border-default bg-bg-surface-hover', 'info', 'text-icon-secondary'],
        'primary' => ['border-primary-border bg-primary-subtle', 'info', 'text-icon-brand'],
        'success' => ['border-success-border bg-success-subtle', 'circle-check', 'text-icon-success'],
        'warning' => ['border-warning-border bg-warning-subtle', 'triangle-alert', 'text-icon-warning'],
        'error' => ['border-error-border bg-error-subtle', 'circle-alert', 'text-icon-error'],
    ][$color] ?? ['border-border-default bg-bg-surface-hover', 'info', 'text-icon-secondary'];
@endphp

<div role="{{ $color === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['flex min-h-13 w-full flex-wrap items-center gap-3 rounded-lg border px-4 py-2', $box]) }}>
    <div class="flex min-w-0 grow basis-60 items-center gap-3">
        @if ($icon)
            <x-icon :name="$iconName" :class="$iconClass" />
        @endif

        <p class="min-w-0 flex-1 text-body-sm text-text-primary">{{ $slot }}</p>
    </div>

    {{-- Aksi di ujung kanan: slot, tautan, atau tombol kirim form. --}}
    @isset($action)
        {{ $action }}
    @elseif ($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="-my-2.5 inline-flex py-2.5 shrink-0 items-center gap-1 rounded-sm text-body-sm-strong whitespace-nowrap text-text-primary">
            {{ $actionLabel }}
            <x-icon name="chevron-right" :size="16" class="text-icon-primary" />
        </a>
    @elseif ($actionLabel && $actionSheet)
        <button type="button" x-data x-on:click="$dispatch('open-modal', @js($actionSheet))" aria-haspopup="dialog" class="-my-2.5 inline-flex py-2.5 shrink-0 items-center gap-1 rounded-sm text-body-sm-strong whitespace-nowrap text-text-primary">
            {{ $actionLabel }}
            <x-icon name="chevron-right" :size="16" class="text-icon-primary" />
        </button>
    @elseif ($actionLabel && $actionForm)
        <button type="submit" form="{{ $actionForm }}" class="-my-2.5 inline-flex py-2.5 shrink-0 items-center gap-1 rounded-sm text-body-sm-strong whitespace-nowrap text-text-primary">
            {{ $actionLabel }}
            <x-icon name="chevron-right" :size="16" class="text-icon-primary" />
        </button>
    @endisset
</div>
