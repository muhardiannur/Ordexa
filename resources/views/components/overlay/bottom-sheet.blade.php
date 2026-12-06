{{--
    DS/10 Bottom Sheet (Customer), selebar frame ponsel. size adalah tinggi minimum:
    272 (konfirmasi), 488 (filter), 760 (detail item). Tanpa title: header tidak tampil.
    Buka: $dispatch('open-modal', 'nama').
--}}
@props([
    'name',
    'title' => null,
    'label' => null,
    'size' => 272,
    'show' => false,
    'focusPanel' => true,
])

<dialog
    x-data
    x-on:open-modal.window="if ($event.detail === @js($name) && ! $el.open) $el.showModal()"
    x-on:close-modal.window="if ($event.detail === @js($name)) $el.close()"
    @if ($show) x-init="$el.showModal()" @endif
    data-lapisan
    @if ($show && $errors->any()) data-seketika x-effect="requestAnimationFrame(() => requestAnimationFrame(() => $el.removeAttribute('data-seketika')))" @endif
    @if ($title) aria-labelledby="{{ $name }}-title" @else aria-label="{{ $label }}" @endif
    class="m-0 h-dvh max-h-none w-screen max-w-none items-end justify-center bg-transparent p-0 pt-10 backdrop:bg-transparent open:flex"
>
    <x-overlay.scrim x-on:click="$el.closest('dialog').close()" />

    {{-- Fokus awal pada panel (bukan tombol tutup); focus-panel="false" bila isi punya autofocus. --}}
    <div data-panel="bawah" tabindex="-1" @if ($focusPanel) autofocus @endif {{ $attributes->class([
        'relative flex outline-hidden max-h-full w-full max-w-customer-max-width flex-col items-center gap-4 rounded-t-xl bg-bg-surface px-5 pt-2 pb-5 text-left shadow-xl',
        'min-h-68' => (int) $size === 272,
        'min-h-122' => (int) $size === 488,
        'min-h-190' => (int) $size === 760,
    ]) }}>
        {{-- Garis pegangan. --}}
        <span class="h-1 w-9 shrink-0 rounded-full bg-border-strong" aria-hidden="true"></span>

        @if ($title)
            {{-- Judul dan tombol tutup. --}}
            <div class="flex w-full items-center justify-between gap-3">
                <h2 id="{{ $name }}-title" class="text-h4 text-text-primary">{{ $title }}</h2>
                <x-action.icon-button icon="x" label="Tutup" variant="ghost" :size="40" x-on:click="$el.closest('dialog').close()" />
            </div>
        @endif

        {{-- Isi yang bisa digulir. --}}
        <div class="-m-1 min-h-0 flex-1 self-stretch overflow-y-auto p-1">{{ $slot }}</div>

        {{-- Tombol bawah. --}}
        @isset($footer)
            <div class="flex w-full shrink-0 items-center gap-3 *:flex-1">{{ $footer }}</div>
        @endisset
    </div>
</dialog>
