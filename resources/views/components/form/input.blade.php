{{--
    DS/06 Input. platform dashboard (44, teks 14) atau customer (52, teks 16).
    size="40" untuk toolbar. Galat diambil dari $errors berdasarkan name.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'tag' => null,
    'helper' => null,
    'helperOnFocus' => false,
    'error' => null,
    'platform' => 'dashboard',
    'size' => null,
    'type' => 'text',
    'value' => null,
    'prefix' => null,
    'suffix' => null,
    'disabled' => false,
    'actionLabel' => null,
    'actionHref' => null,
])

@php
    // Nama isian dipakai untuk id dan mencari pesan galat.
    $errorKey = rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= str_replace('.', '-', $errorKey);
    $error ??= isset($errors) ? $errors->first($errorKey) : null;

    $isCustomer = $platform === 'customer';
    $size = (int) ($size ?? ($isCustomer ? 52 : 44));

    // Kata sandi tidak pernah diisi ulang ke halaman.
    $value = $type === 'password' ? null : old($errorKey, $value);
@endphp

{{-- Label dan pesan diurus komponen field. --}}
<x-form.field :id="$id" :label="$label" :tag="$tag" :helper="$helper" :helper-on-focus="$helperOnFocus" :error="$error" :disabled="$disabled" :action-label="$actionLabel" :action-href="$actionHref">
    <div @class([
        'flex items-center gap-2 border bg-bg-surface px-3 transition-shadow',
        'focus-within:shadow-focus has-disabled:bg-bg-surface-hover has-aria-invalid:border-error-main',
        'h-10' => $size === 40,
        'h-11' => $size === 44,
        'h-13' => $size === 52,
        'rounded-lg' => $isCustomer,
        'rounded-md' => ! $isCustomer,
        'border-error-main' => $error,
        'border-border-strong focus-within:border-border-focus' => ! $error,
    ])>
        {{-- Teks awalan, misalnya Rp. --}}
        @if ($prefix)
            <span class="text-body-sm text-text-muted">{{ $prefix }}</span>
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($value !== null) value="{{ $value }}" @endif
            @disabled($disabled)
            @if ($error) aria-invalid="true" @endif
            @if ($error || $helper) aria-describedby="{{ $id }}-help" @endif
            {{ $attributes->class([
                'h-full w-full min-w-0 flex-1 bg-transparent text-text-primary outline-hidden placeholder:text-text-muted disabled:text-text-muted',
                'text-body' => $isCustomer,
                'text-body-sm pointer-coarse:text-body' => ! $isCustomer,
            ]) }}
        >

        {{-- Teks akhiran. --}}
        @if ($suffix)
            <span class="text-body-sm text-text-muted">{{ $suffix }}</span>
        @endif
    </div>
</x-form.field>
