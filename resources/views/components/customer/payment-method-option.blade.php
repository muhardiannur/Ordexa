{{-- DS/11 Opsi Metode Bayar (C-04): satu kartu pilihan, radio di kanan. Atribut diteruskan ke input. --}}
@props([
    'value',
    'title',
    'description',
    'icon',
    'checked' => false,
])

<x-form.radio
    name="metode"
    :value="$value"
    :checked="$checked"
    wrapper-class="flex! min-h-18 w-full cursor-pointer flex-row-reverse gap-3! rounded-lg border border-border-strong bg-bg-surface p-4 has-checked:border-primary-default has-checked:bg-primary-subtle has-checked:inset-ring has-checked:inset-ring-primary-default"
    :attributes="$attributes"
>
    <span class="flex min-w-0 flex-1 items-center gap-3">
        <x-icon :name="$icon" :size="24" class="text-icon-primary" />
        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span class="text-body-sm-strong text-text-primary">{{ $title }}</span>
            <span class="text-caption text-text-secondary">{{ $description }}</span>
        </span>
    </span>
</x-form.radio>
