{{--
    DS/06 Textarea dengan penghitung. Melebihi batas ditandai merah (tidak dipotong).
    Validasi server tetap wajib; samakan newline \r\n menjadi \n sebelum menghitung.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'tag' => null,
    'error' => null,
    'value' => null,
    'maxlength' => 100,
    'overLimitMessage' => null,
    'disabled' => false,
    'keepOld' => true,
])

@php
    $errorKey = rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= str_replace('.', '-', $errorKey);
    $error ??= isset($errors) ? $errors->first($errorKey) : null;
    // keep-old="false": form berulang di satu halaman tidak ikut terisi ulang dari form lain.
    $value = str_replace("\r\n", "\n", (string) ($keepOld ? old($errorKey, $value) : $value));
    $maxlength = (int) $maxlength;
    $overLimitMessage ??= "Catatan maksimal {$maxlength} karakter.";
@endphp

<x-form.field :id="$id" :label="$label" :tag="$tag" :disabled="$disabled">
    <div x-data="{ jumlah: @js(mb_strlen($value)), maks: @js($maxlength) }" class="flex flex-col gap-2">
        <div
            class="flex min-h-24 flex-col gap-1 rounded-md border bg-bg-surface p-3 transition-shadow focus-within:shadow-focus has-disabled:bg-bg-surface-hover {{ $error ? 'border-error-main' : 'border-border-strong focus-within:border-border-focus' }}"
            x-bind:class="jumlah > maks && 'ring-1 ring-inset ring-error-main'"
        >
            {{-- Isian teks. --}}
            <textarea
                id="{{ $id }}"
                name="{{ $name }}"
                rows="2"
                @disabled($disabled)
                x-on:input="jumlah = [...$el.value].length"
                x-bind:aria-invalid="(jumlah > maks || @js((bool) $error)) ? 'true' : 'false'"
                aria-describedby="{{ $id }}-count {{ $id }}-help"
                {{ $attributes->class('w-full flex-1 resize-y bg-transparent text-body-sm pointer-coarse:text-body text-text-primary outline-hidden placeholder:text-text-muted disabled:text-text-muted') }}
            >{{ $value }}</textarea>
            <span
                id="{{ $id }}-count"
                class="text-right text-caption"
                x-bind:class="jumlah > maks ? 'text-error-strong' : 'text-text-muted'"
                x-text="`${jumlah}/${maks}`"
            >{{ mb_strlen($value) }}/{{ $maxlength }}</span>
        </div>

        {{-- Pesan galat atau peringatan lewat batas. --}}
        <div id="{{ $id }}-help" aria-live="polite">
            @if ($error)
                <p class="text-caption text-error-strong">{{ $error }}</p>
            @else
                <p x-show="jumlah > maks" x-cloak class="text-caption text-error-strong">{{ $overLimitMessage }}</p>
            @endif
        </div>
    </div>
</x-form.field>
