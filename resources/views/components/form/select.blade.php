{{--
    DS/06 Select. variant labeled (44, di dalam form) atau plain (40, filter dan sel tabel).
    options: [nilai => label]; opsi khusus bisa dikirim lewat slot.
    Placeholder pada labeled tidak bisa dipilih; pada plain bisa ("Semua kategori").
--}}
@props([
    'name',
    'id' => null,
    'variant' => 'labeled',
    'label' => null,
    'tag' => null,
    'helper' => null,
    'error' => null,
    'placeholder' => null,
    'options' => [],
    'selected' => null,
    'icon' => null,
    'disabled' => false,
])

@php
    $errorKey = rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= str_replace('.', '-', $errorKey);
    $error ??= isset($errors) ? $errors->first($errorKey) : null;
    $isPlain = $variant === 'plain';
    $current = (string) old($errorKey, $selected);
@endphp

<x-form.field
    :id="$id"
    :label="$isPlain ? null : $label"
    :tag="$tag"
    :helper="$helper"
    :error="$error"
    :disabled="$disabled"
>
    {{-- Perubahan ditangkap di pembungkus supaya x-on:change milik pemanggil di select tidak tertimpa. --}}
    <div x-data="{ kosong: @js($current === '') }" x-on:change="kosong = $event.target.value === ''" @class([
        'relative flex items-center gap-2 rounded-md border bg-bg-surface px-3 transition-shadow',
        // Bukan has-disabled: opsi placeholder yang nonaktif akan ikut cocok.
        'focus-within:shadow-focus has-[select:disabled]:bg-bg-surface-hover',
        'h-10' => $isPlain,
        'h-11' => ! $isPlain,
        'border-error-main' => $error,
        'border-border-strong focus-within:border-border-focus' => ! $error,
    ])>
        @if ($icon)
            <x-icon :name="$icon" class="text-icon-secondary" />
        @endif

        {{-- Daftar pilihan. --}}
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @disabled($disabled)
            @if ($isPlain && $label) aria-label="{{ $label }}" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($error || $helper) aria-describedby="{{ $id }}-help" @endif
            x-bind:data-empty="kosong"
            @if ($current === '') data-empty="true" @endif
            {{ $attributes->class('h-full w-full min-w-0 flex-1 appearance-none truncate bg-transparent pr-7 text-body-sm pointer-coarse:text-body text-text-primary outline-hidden disabled:text-text-muted data-empty:text-text-muted') }}
        >
            @if ($placeholder !== null)
                <option value="" @selected($current === '') @disabled(! $isPlain)>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>

        {{-- Panah penanda dropdown. --}}
        <x-icon name="chevron-down" class="pointer-events-none absolute right-3 text-icon-secondary" />
    </div>
</x-form.field>
