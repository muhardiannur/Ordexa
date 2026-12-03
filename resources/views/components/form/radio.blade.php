{{-- DS/06 Radio. Atribut diteruskan ke <input>. Isi label lewat prop label atau slot. --}}
@props([
    'name',
    'value',
    'label' => null,
    'checked' => false,
    'disabled' => false,
    'wrapperClass' => '',
])

<label @class(['inline-flex items-center gap-2 pointer-coarse:min-h-11 has-disabled:opacity-50', $wrapperClass])>
    {{-- Lingkaran pilihan. --}}
    <span class="relative inline-flex size-6 shrink-0">
        <input
            type="radio"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{ $attributes->class('peer size-6 appearance-none rounded-full border-control border-border-strong bg-bg-surface transition-colors checked:border-2 checked:border-primary-default') }}
        >
        <span class="pointer-events-none invisible absolute inset-0 m-auto size-2.5 rounded-full bg-primary-default peer-checked:visible"></span>
    </span>

    {{-- Label. --}}
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($label)
        <span class="text-body-sm text-text-primary">{{ $label }}</span>
    @endif
</label>
