{{-- DS/08 Dropdown Item. danger diletakkan paling akhir (diberi pemisah). --}}
@props([
    'href' => null,
    'icon' => null,
    'variant' => 'neutral',
    'type' => 'button',
])

@php
    $isDanger = $variant === 'danger';
    $classes = [
        'flex h-10 w-full items-center gap-2 rounded-sm px-3 text-left text-label whitespace-nowrap focus-visible:-outline-offset-3',
        'text-text-primary hover:bg-bg-hover' => ! $isDanger,
        'text-error-strong hover:bg-error-subtle' => $isDanger,
    ];
@endphp

@if ($isDanger)
    <div role="separator" class="my-0 h-px bg-border-default first:hidden"></div>
@endif

@if ($href !== null)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" :size="16" :class="$isDanger ? 'text-icon-error' : 'text-icon-secondary'" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" role="menuitem" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" :size="16" :class="$isDanger ? 'text-icon-error' : 'text-icon-secondary'" />@endif
        {{ $slot }}
    </button>
@endif
