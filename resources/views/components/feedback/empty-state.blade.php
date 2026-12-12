{{-- DS/07 Empty State. placement: page (area konten utama) atau card. Tombol lewat slot "action". --}}
@props([
    'placement' => 'page',
    'icon' => null,
    'title',
    'description' => null,
])

@php
    $isPage = $placement !== 'card';
@endphp

<div {{ $attributes->class([
    'flex w-full flex-col items-center text-center',
    'gap-4 px-6 py-12' => $isPage,
    'flex-1 justify-center gap-3 p-6' => ! $isPage, // di kartu: isi dipusatkan penuh
]) }}>
    {{-- Ikon bulat. --}}
    @if ($icon)
        <span @class([
            'flex items-center justify-center rounded-full bg-bg-surface-hover text-icon-muted',
            'size-24' => $isPage,
            'size-14' => ! $isPage,
        ])>
            <x-icon :name="$icon" :size="$isPage ? 40 : 24" />
        </span>
    @endif

    {{-- Judul dan penjelasan. --}}
    <div class="flex flex-col gap-1">
        <p @class(['text-text-primary', 'text-h4' => $isPage, 'text-body-sm-strong' => ! $isPage])>{{ $title }}</p>
        @if ($description)
            <p @class(['text-text-secondary', 'text-body-sm' => $isPage, 'text-caption' => ! $isPage])>{{ $description }}</p>
        @endif
    </div>

    {{-- Tombol ajakan. --}}
    @isset($action)
        <div class="flex flex-wrap items-center justify-center gap-3">{{ $action }}</div>
    @endisset

    {{ $slot }}
</div>
