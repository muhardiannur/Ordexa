{{--
    DS/05 Tombol (40), Tombol Besar (52/44), Tombol Kecil (28).
    loading: status dari server. loading-when: ekspresi Alpine. submit-loading: otomatis saat form dikirim.
    disabled-when: ekspresi Alpine untuk nonaktif; disabled hanya menjadi keadaan awal dari server.
--}}
@props([
    'variant' => 'primary',
    'size' => 40,
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
    'disabled' => false,
    'loading' => false,
    'loadingLabel' => 'Memproses…',
    'loadingWhen' => null,
    'submitLoading' => false,
    'disabledWhen' => null,
])

@php
    // Ada href berarti dirender sebagai tautan, bukan tombol.
    $isLink = $href !== null;

    if ($submitLoading) {
        $type = 'submit';
        $loadingWhen = 'sedangKirim';
    }

    // Ukuran tombol sesuai tinggi di Figma.
    $sizes = [
        40 => 'h-10 gap-2 rounded-md px-4 text-body-sm-strong',
        52 => 'h-13 gap-2 rounded-lg px-5 text-body-sm-strong',
        44 => 'h-11 gap-2 rounded-lg px-5 text-body-sm-strong',
        28 => 'relative h-7 gap-2 rounded-md px-3 text-caption-strong pointer-coarse:after:absolute pointer-coarse:after:-inset-x-1 pointer-coarse:after:-inset-y-2',
    ];

    // Warna dasar dipisah dari hover/pressed supaya tautan nonaktif tidak bereaksi.
    $variants = [
        'primary' => ['bg-primary-default text-text-on-primary', 'hover:bg-primary-hover active:bg-primary-pressed'],
        'secondary' => ['border border-border-strong bg-bg-surface text-text-primary disabled:text-text-disabled disabled:aria-busy:text-text-primary', 'hover:bg-bg-hover active:bg-bg-surface-hover'],
        'ghost' => ['text-text-secondary', 'hover:bg-bg-hover active:bg-bg-surface-hover'],
        'danger' => ['bg-error-main text-text-inverse', 'hover:bg-error-strong active:bg-error-strong'],
        'danger-outline' => ['border border-border-strong bg-bg-surface text-error-strong disabled:text-text-disabled disabled:aria-busy:text-error-strong', 'hover:border-error-border hover:bg-error-subtle active:border-error-border active:bg-error-subtle'],
        'success' => ['bg-success-strong text-text-on-primary', ''],
    ];

    [$baseColor, $interactive] = $variants[$variant] ?? $variants['primary'];

    // Gabungan class akhir.
    $classes = [
        'inline-flex items-center justify-center whitespace-nowrap transition-colors',
        $sizes[(int) $size] ?? $sizes[40],
        $baseColor,
        $interactive => ! ($isLink && $disabled),
        'disabled:pointer-events-none disabled:opacity-50 disabled:aria-busy:opacity-100',
        'pointer-events-none opacity-50' => $isLink && $disabled,
    ];
@endphp

{{-- Versi tautan. --}}
@if ($isLink)
    <a
        @if (! $disabled) href="{{ $href }}" @else role="link" aria-disabled="true" @endif
        {{ $attributes->class($classes) }}
    >
        @if ($icon)<x-icon :name="$icon" :size="16" />@endif
        <span>{{ $slot }}</span>
        @if ($iconRight)<x-icon :name="$iconRight" :size="16" />@endif
    </a>
@else
    {{-- Versi tombol, termasuk keadaan memproses. --}}
    <button
        type="{{ $type }}"
        @disabled($disabled || $loading)
        @if ($loading) aria-busy="true" @endif
        @if ($submitLoading)
            x-data="{ sedangKirim: false }"
            x-init="$el.form?.addEventListener('submit', (e) => setTimeout(() => sedangKirim = ! e.defaultPrevented))"
            x-on:pageshow.window="sedangKirim = false"
        @endif
        @if ($loadingWhen || $disabledWhen)
            x-bind:disabled="({{ $disabledWhen ?? ($disabled ? 'true' : 'false') }}) || ({{ $loadingWhen ?? 'false' }})"
        @endif
        @if ($loadingWhen)
            x-bind:aria-busy="({{ $loadingWhen }}) ? 'true' : 'false'"
        @endif
        {{ $attributes->class($classes) }}
    >
        @if ($loadingWhen)
            <span x-show="{{ $loadingWhen }}" x-cloak class="contents">
                <x-icon name="loader-circle" :size="16" class="animate-spinner" />
                <span>{{ $loadingLabel }}</span>
            </span>
            <span x-show="! ({{ $loadingWhen }})" class="contents">
                @if ($icon)<x-icon :name="$icon" :size="16" />@endif
                <span>{{ $slot }}</span>
                @if ($iconRight)<x-icon :name="$iconRight" :size="16" />@endif
            </span>
        @elseif ($loading)
            <x-icon name="loader-circle" :size="16" class="animate-spinner" />
            <span>{{ $loadingLabel }}</span>
        @else
            @if ($icon)<x-icon :name="$icon" :size="16" />@endif
            <span>{{ $slot }}</span>
            @if ($iconRight)<x-icon :name="$iconRight" :size="16" />@endif
        @endif
    </button>
@endif
