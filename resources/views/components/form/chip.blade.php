{{--
    DS/06 Chip (kategori C-01). Tanpa href menjadi tombol (aria-pressed);
    selected-when: ekspresi Alpine untuk pilihan di sisi browser.
--}}
@props([
    'selected' => false,
    'href' => null,
    'selectedWhen' => null,
])

@php
    // Class dasar, saat dipilih, dan saat tidak.
    $base = 'inline-flex h-9 shrink-0 items-center justify-center rounded-full border px-4 whitespace-nowrap transition-colors';
    $on = 'border-primary-default bg-primary-subtle text-body-sm-strong text-primary-strong';
    $off = 'border-border-strong bg-bg-surface text-body-sm text-text-secondary hover:bg-bg-hover';
@endphp

{{-- Tautan atau tombol pilihan. --}}
@if ($href !== null)
    <a href="{{ $href }}" @if ($selected) aria-current="true" @endif {{ $attributes->class([$base, $selected ? $on : $off]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="button"
        aria-pressed="{{ $selected ? 'true' : 'false' }}"
        @if ($selectedWhen)
            x-bind:aria-pressed="({{ $selectedWhen }}) ? 'true' : 'false'"
            x-bind:class="({{ $selectedWhen }}) ? '{{ $on }}' : '{{ $off }}'"
            {{ $attributes->class($base) }}
        @else
            {{ $attributes->class([$base, $selected ? $on : $off]) }}
        @endif
    >
        {{ $slot }}
    </button>
@endif
