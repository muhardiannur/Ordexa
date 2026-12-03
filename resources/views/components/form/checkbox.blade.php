{{--
    DS/06 Checkbox, termasuk indeterminate. Atribut diteruskan ke <input>.
    Isi label lewat prop label atau slot; tanpa keduanya wajib memberi aria-label.
--}}
@props([
    'name' => null,
    'value' => '1',
    'label' => null,
    'checked' => false,
    'indeterminate' => false,
    'disabled' => false,
    'wrapperClass' => '',
])

<label @class(['inline-flex items-center gap-2 pointer-coarse:min-h-11 has-disabled:opacity-50', $wrapperClass])>
    {{-- Kotak centang dengan ikon centang dan strip. --}}
    <span class="relative inline-flex size-5 shrink-0">
        <input
            type="checkbox"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            @if ($indeterminate) x-data x-init="$el.indeterminate = true" @endif
            {{ $attributes->class('peer size-5 appearance-none rounded-checkbox border border-border-strong bg-bg-surface transition-colors checked:border-primary-default checked:bg-primary-default indeterminate:border-primary-default indeterminate:bg-primary-default') }}
        >
        <x-icon name="check" :size="14" class="pointer-events-none invisible absolute inset-0 m-auto text-icon-on-primary peer-checked:visible peer-indeterminate:invisible" />
        <x-icon name="minus" :size="14" class="pointer-events-none invisible absolute inset-0 m-auto text-icon-on-primary peer-indeterminate:visible" />
    </span>

    {{-- Label. --}}
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($label)
        <span class="text-body-sm text-text-primary">{{ $label }}</span>
    @endif
</label>
