{{--
    DS/11 Hasil Pembayaran: status success, failed, atau expired.
    Slot utama: rincian (opsional). Slot "actions": tombol.
--}}
@props([
    'status' => 'success',
    'title' => null,
    'titleId' => null,
    'description' => null,
    'code' => null,
])

@php
    $title ??= ['success' => 'Pembayaran Berhasil', 'failed' => 'Pembayaran Gagal', 'expired' => 'Batas Waktu Habis'][$status];
@endphp

<div {{ $attributes->class('flex w-full flex-col items-center gap-4 text-center') }}>
    {{-- Berhasil tampil dengan centang; selain itu kotak galat. --}}
    @if ($status === 'success')
        <span class="flex size-20 items-center justify-center rounded-full bg-success-subtle">
            <span class="flex size-14 items-center justify-center rounded-full bg-success-main text-icon-on-primary">
                <x-icon name="check" :size="26" class="stroke-strong" />
            </span>
        </span>
        <div class="flex flex-col gap-1">
            <h2 @if ($titleId) id="{{ $titleId }}" @endif class="text-h3 text-text-primary">{{ $title }}</h2>
            @if ($description)
                <p class="text-body-sm text-text-secondary">{{ $description }}</p>
            @endif
        </div>
        @if ($code)
            <p class="text-mono-h4 text-text-primary">{{ $code }}</p>
        @endif
    @else
        <x-feedback.alert color="error" :title="$title" class="text-left">{{ $description }}</x-feedback.alert>
    @endif

    {{ $slot }}

    {{-- Tombol. --}}
    @isset($actions)
        <div class="flex w-full flex-col gap-3">{{ $actions }}</div>
    @endisset
</div>
