{{--
    DS/10 Dialog Konfirmasi: neutral (440) atau danger (480).
    Dengan action: tombol konfirmasi mengirim form (method POST, PUT, PATCH, DELETE).
    Tanpa action: tombol konfirmasi mengirim event "confirm" berisi nama dialog.
    Slot utama dipakai untuk isian alasan (ikut terkirim bersama form).
    Fokus awal pada tombol batal. Buka: $dispatch('open-modal', 'nama').
--}}
@props([
    'name',
    'title',
    'description' => null,
    'confirmLabel',
    'cancelLabel' => 'Batal',
    'variant' => 'neutral',
    'action' => null,
    'method' => 'POST',
    'show' => false,
])

@php
    $isDanger = $variant === 'danger';
    $method = strtoupper($method);
    $wrapper = $action === null ? 'div' : 'form';
@endphp

<dialog
    x-data
    data-name="{{ $name }}"
    x-on:open-modal.window="if ($event.detail === @js($name) && ! $el.open) $el.showModal()"
    x-on:close-modal.window="if ($event.detail === @js($name)) $el.close()"
    @if ($show) x-init="$el.showModal()" @endif
    data-lapisan
    @if ($show && $errors->any()) data-seketika x-effect="requestAnimationFrame(() => requestAnimationFrame(() => $el.removeAttribute('data-seketika')))" @endif
    role="alertdialog"
    aria-labelledby="{{ $name }}-title"
    @if ($description) aria-describedby="{{ $name }}-description" @endif
    class="m-0 h-dvh max-h-none w-screen max-w-none items-center justify-center bg-transparent p-4 backdrop:bg-transparent open:flex"
>
    <x-overlay.scrim x-on:click="$el.closest('dialog').close()" />

    <{{ $wrapper }}
        data-panel="tengah"
        @if ($action !== null) method="POST" action="{{ $action }}" @endif
        {{ $attributes->class([
            'relative flex max-h-full w-full flex-col gap-6 overflow-y-auto rounded-xl bg-bg-surface p-6 text-left shadow-xl',
            'max-w-modal-width' => ! $isDanger,
            'max-w-modal-width-destructive' => $isDanger,
        ]) }}
    >
        @if ($action !== null)
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif
        @endif

        {{-- Pertanyaan konfirmasi. --}}
        <div class="flex flex-col gap-2">
            <h2 id="{{ $name }}-title" class="text-h4 text-text-primary">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $name }}-description" class="text-body-sm text-text-secondary">{{ $description }}</p>
            @endif
        </div>

        {{ $slot }}

        {{-- Tombol batal dan konfirmasi. --}}
        <div class="flex flex-wrap items-center justify-end gap-3">
            <x-action.button variant="secondary" autofocus x-on:click="$el.closest('dialog').close()">{{ $cancelLabel }}</x-action.button>

            @if ($action !== null)
                <x-action.button :variant="$isDanger ? 'danger' : 'primary'" submit-loading>{{ $confirmLabel }}</x-action.button>
            @else
                <x-action.button :variant="$isDanger ? 'danger' : 'primary'" x-on:click="$dispatch('confirm', $root.dataset.name)">{{ $confirmLabel }}</x-action.button>
            @endif
        </div>
    </{{ $wrapper }}>
</dialog>
