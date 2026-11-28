{{-- DS/06 Opsi Baris (C-02). Seluruh baris bisa diketuk. price: tambahan harga (angka). --}}
@props([
    'variant' => 'radio',
    'name',
    'value',
    'label',
    'price' => null,
    'checked' => false,
    'disabled' => false,
])

<x-dynamic-component
    :component="$variant === 'checkbox' ? 'form.checkbox' : 'form.radio'"
    :name="$name"
    :value="$value"
    :checked="$checked"
    :disabled="$disabled"
    wrapper-class="flex! h-11 w-full gap-3!"
    :attributes="$attributes"
>
    <span class="min-w-0 flex-1 truncate text-body-sm text-text-primary">{{ $label }}</span>
    @if ($price)
        <span class="text-body-sm text-text-secondary tabular-nums">+{{ \App\Support\Format::rupiah($price) }}</span>
    @endif
</x-dynamic-component>
