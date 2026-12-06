{{--
    DS/10 Modal: size 440, 600, atau 720. Konfirmasi memakai overlay.confirm-dialog.
    Buka: $dispatch('open-modal', 'nama'). Tutup: $dispatch('close-modal', 'nama').
    show: terbuka saat halaman dimuat (misalnya setelah galat validasi).
    Elemen <dialog> memberi fokus terperangkap dan Esc.
    bare: tanpa baris judul (dialog hasil pembayaran); isi wajib punya judul ber-id "{name}-title".
--}}
@props([
    'name',
    'title' => null,
    'bare' => false,
    'description' => null,
    'size' => 440,
    'show' => false,
    'focusPanel' => true,
    'dismissible' => true,
])

<dialog
    x-data
    x-on:open-modal.window="if ($event.detail === @js($name) && ! $el.open) $el.showModal()"
    x-on:close-modal.window="if ($event.detail === @js($name)) $el.close()"
    @if ($show) x-init="$el.showModal()" @endif
    data-lapisan
    @if ($show && $errors->any()) data-seketika x-effect="requestAnimationFrame(() => requestAnimationFrame(() => $el.removeAttribute('data-seketika')))" @endif
    {{-- Chromium mengabaikan pencegahan "cancel" untuk dialog yang dibuka tanpa klik, jadi Esc dicegah di keydown. --}}
    @unless ($dismissible) closedby="none" x-on:cancel.prevent x-on:keydown.escape.prevent @endunless
    aria-labelledby="{{ $name }}-title"
    class="m-0 h-dvh max-h-none w-screen max-w-none items-center justify-center bg-transparent p-4 backdrop:bg-transparent open:flex"
>
    @if ($dismissible)
        <x-overlay.scrim x-on:click="$el.closest('dialog').close()" />
    @else
        <x-overlay.scrim />
    @endif

    {{-- Fokus awal pada panel (bukan tombol tutup); focus-panel="false" bila isi punya autofocus. --}}
    <div data-panel="tengah" tabindex="-1" @if ($focusPanel) autofocus @endif {{ $attributes->class([
        'relative flex outline-hidden max-h-full w-full flex-col gap-5 rounded-xl bg-bg-surface p-6 text-left shadow-xl',
        'max-w-modal-width' => (int) $size === 440,
        'max-w-modal-width-md' => (int) $size === 600,
        'max-w-modal-width-lg' => (int) $size === 720,
    ]) }}>
        {{-- Judul dan tombol tutup. --}}
        @unless ($bare)
            <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 flex-col gap-1">
                    <h2 id="{{ $name }}-title" class="text-h3 text-text-primary">{{ $title }}</h2>
                    @if ($description)
                        <p class="text-body-sm text-text-secondary">{{ $description }}</p>
                    @endif
                </div>
                @if ($dismissible)
                    <x-action.icon-button icon="x" label="Tutup" variant="ghost" :size="40" x-on:click="$el.closest('dialog').close()" />
                @endif
            </div>
        @endunless

        {{-- Isi modal. --}}
        <div class="-m-1 min-h-0 overflow-y-auto p-1">{{ $slot }}</div>

        {{-- Tombol bawah. --}}
        @isset($footer)
            <div class="flex flex-wrap items-center justify-end gap-3">{{ $footer }}</div>
        @endisset
    </div>
</dialog>
