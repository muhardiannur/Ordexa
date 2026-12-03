{{--
    DS/10 Panel Samping. variant form (640, footer aksi) atau detail (560, hanya baca).
    Tombol footer mengirim form di isi panel lewat atribut form="id-form".
    Buka: $dispatch('open-modal', 'nama'). close-href: tujuan URL setelah panel ditutup
    (untuk panel yang punya rute sendiri, misalnya T-03 dan T-06).
--}}
@props([
    'name',
    'title',
    'variant' => 'form',
    'show' => false,
    'focusPanel' => true,
    'closeHref' => null,
])

@php
    $isDetail = $variant === 'detail';
@endphp

<dialog
    x-data
    x-on:open-modal.window="if ($event.detail === @js($name) && ! $el.open) $el.showModal()"
    x-on:close-modal.window="if ($event.detail === @js($name)) $el.close()"
    @if ($show) x-init="$el.showModal()" @endif
    @if ($closeHref) x-on:close="window.location.assign(@js($closeHref))" @endif
    aria-labelledby="{{ $name }}-title"
    class="m-0 h-dvh max-h-none w-full max-w-none justify-end bg-transparent p-0 backdrop:bg-transparent open:flex"
>
    <x-overlay.scrim x-on:click="$el.closest('dialog').close()" />

    {{-- Fokus awal pada panel (bukan tombol tutup); focus-panel="false" bila isi punya autofocus. --}}
    <div tabindex="-1" @if ($focusPanel) autofocus @endif {{ $attributes->class([
        'relative flex outline-hidden h-full w-full flex-col rounded-l-xl bg-bg-surface text-left shadow-xl transition-transform duration-slow ease-standard starting:translate-x-full',
        'max-w-drawer-width' => ! $isDetail,
        'max-w-side-panel-width' => $isDetail,
    ]) }}>
        {{-- Judul, badge, dan tombol tutup. --}}
        <div class="flex min-h-20 items-center gap-3 border-b border-border-default px-6 py-5">
            <h2 id="{{ $name }}-title" class="min-w-0 truncate text-text-primary {{ $isDetail ? 'text-mono-h4' : 'text-h3' }}">{{ $title }}</h2>
            {{ $badge ?? '' }}
            <span class="flex-1"></span>
            <x-action.icon-button icon="x" label="Tutup" variant="ghost" :size="40" x-on:click="$el.closest('dialog').close()" />
        </div>

        {{-- Isi panel. --}}
        <div class="min-h-0 flex-1 overflow-y-auto p-6">{{ $slot }}</div>

        {{-- Tombol bawah, hanya untuk panel form. --}}
        @if (! $isDetail && isset($footer))
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-border-default px-6 py-4">{{ $footer }}</div>
        @endif
    </div>
</dialog>
