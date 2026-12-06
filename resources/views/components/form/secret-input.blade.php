{{--
    DS/06 Input Rahasia. Setelah disimpan (saved) hanya penanda tersamar yang dirender.
    JANGAN pernah mengirim nilai utuh ke komponen ini; cukup 4 karakter terakhir (last4).
    Nilai tidak diisi ulang dari old() dan tidak ada tombol intip.
--}}
@props([
    'name',
    'id' => null,
    'label',
    'saved' => false,
    'last4' => null,
    'helper' => null,
    'error' => null,
])

@php
    $id ??= str_replace(['[', ']'], ['-', ''], $name);
    $error ??= isset($errors) ? $errors->first($name) : null;
    $helper ??= $saved
        ? 'Hanya 4 karakter terakhir yang ditampilkan.'
        : 'Disimpan terenkripsi dan tidak ditampilkan utuh.';

    // Yang tampil hanya titik dan 4 karakter terakhir.
    $masked = str_repeat('•', 20).($last4 ? mb_substr($last4, -4) : '');
@endphp

<x-form.field :id="$id" :label="$label" :helper="$helper" :error="$error">
    <div @class([
        'flex h-11 items-center gap-2 rounded-md border px-3 transition-shadow',
        'border-border-strong bg-bg-surface-hover' => $saved,
        'bg-bg-surface focus-within:shadow-focus' => ! $saved,
        'border-border-strong focus-within:border-border-focus' => ! $saved && ! $error,
        'border-error-main' => ! $saved && $error,
    ])>
        {{-- Sudah tersimpan tampil tersamar; belum tersimpan tampil isian. --}}
        @if ($saved)
            <x-icon name="lock" :size="16" class="text-icon-muted" />
            <output id="{{ $id }}" class="truncate text-mono text-text-secondary">{{ $masked }}</output>
        @else
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="password"
                autocomplete="new-password"
                spellcheck="false"
                @if ($error) aria-invalid="true" @endif
                @if ($error || $helper) aria-describedby="{{ $id }}-help" @endif
                {{ $attributes->class('h-full w-full min-w-0 flex-1 bg-transparent text-body-sm pointer-coarse:text-body text-text-primary outline-hidden placeholder:text-text-muted') }}
            >
        @endif
    </div>
</x-form.field>
