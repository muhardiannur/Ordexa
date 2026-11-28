{{-- DS/08 Nav Item. Tanpa href menjadi tombol (Keluar). --}}
@props([
    'icon',
    'href' => null,
    'active' => false,
    'type' => 'button',
])

@php
    $classes = [
        'flex h-10 w-full items-center gap-3 rounded-md px-3 text-left transition-colors',
        'bg-primary-subtle text-body-sm-strong text-primary-strong' => $active,
        'text-label text-text-secondary hover:bg-bg-hover' => ! $active,
    ];
@endphp

@if ($href !== null)
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class($classes) }}>
        <x-icon :name="$icon" />
        <span class="truncate">{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        <x-icon :name="$icon" />
        <span class="truncate">{{ $slot }}</span>
    </button>
@endif
