{{--
    DS/06 Toggle. label wajib ("selalu dengan label"); hide-label menyembunyikannya
    secara visual saja (misalnya di sel tabel). Atribut diteruskan ke <input>.
--}}
@props([
    'name' => null,
    'value' => '1',
    'label',
    'hideLabel' => false,
    'checked' => false,
    'disabled' => false,
])

<label class="inline-flex items-center gap-2 pointer-coarse:min-h-11 pointer-coarse:min-w-11 has-disabled:opacity-50">
    {{-- Saklar dan bulatannya. --}}
    <span class="relative inline-flex h-6 w-10 shrink-0">
        <input
            type="checkbox"
            role="switch"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{ $attributes->class('peer h-6 w-10 appearance-none rounded-full bg-border-strong transition-colors checked:bg-success-main') }}
        >
        <span class="pointer-events-none absolute top-0.5 left-0.5 size-5 rounded-full bg-bg-surface shadow-sm transition-transform peer-checked:translate-x-4"></span>
    </span>
    <span @class(['text-body-sm text-text-primary', 'sr-only' => $hideLabel])>{{ $label }}</span>
</label>
