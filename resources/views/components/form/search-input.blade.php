{{--
    DS/06 Input Pencarian 320x40. label dipakai sebagai aria-label (default: placeholder).
    live: hasil disaring sambil mengetik (app.js); change ditahan supaya form tidak memuat ulang halaman saat kursor pindah.
--}}
@props([
    'name' => 'q',
    'placeholder',
    'label' => null,
    'value' => null,
    'live' => false,
])

<div {{ $attributes->only('class')->class('flex h-10 w-full items-center gap-2 rounded-md border border-border-strong bg-bg-surface px-3 transition-shadow focus-within:border-border-focus focus-within:shadow-focus sm:w-80') }}>
    <x-icon name="search" class="text-icon-muted" />
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value ?? request()->query($name) }}"
        placeholder="{{ $placeholder }}"
        aria-label="{{ $label ?? $placeholder }}"
        @if ($live) data-cari-langsung x-data x-on:change.stop="" @endif
        {{ $attributes->except('class')->class('h-full w-full min-w-0 flex-1 bg-transparent text-body-sm pointer-coarse:text-body text-text-primary outline-hidden placeholder:text-text-muted') }}
    >
</div>
