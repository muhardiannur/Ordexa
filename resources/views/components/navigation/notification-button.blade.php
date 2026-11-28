{{-- DS/08 Tombol Notifikasi (T-15). Titik bila ada yang baru. --}}
@props([
    'hasNew' => false,
])

<button
    type="button"
    aria-label="{{ $hasNew ? 'Notifikasi, ada yang belum dibaca' : 'Notifikasi' }}"
    {{ $attributes->class('relative inline-flex size-10 shrink-0 items-center justify-center rounded-md text-icon-secondary transition-colors hover:bg-bg-hover') }}
>
    <x-icon name="bell" />
    @if ($hasNew)
        <span class="absolute top-2 right-1.5 size-2.5 rounded-full border-2 border-bg-surface bg-primary-default"></span>
    @endif
</button>
