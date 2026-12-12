{{--
    DS/12 Opsi Paket (P-03 dan Ubah Paket T-13). Atribut diteruskan ke <input>.
    tag: label di samping nama, mis. "Paket saat ini". disabled: tampil redup.
--}}
@props([
    'name',
    'value',
    'title',
    'description' => null,
    'price',
    'tag' => null,
    'checked' => false,
    'disabled' => false,
])

<div @class([
    'w-full rounded-lg border transition-colors',
    'border-border-strong bg-bg-surface has-checked:border-primary-default has-checked:bg-primary-subtle has-checked:ring-1 has-checked:ring-primary-default has-checked:ring-inset' => ! $disabled,
    'border-border-default bg-bg-surface-hover' => $disabled,
])>
    <x-form.radio
        :name="$name"
        :value="$value"
        :checked="$checked"
        :disabled="$disabled"
        wrapper-class="w-full gap-4 rounded-lg px-5 py-4 has-disabled:opacity-100"
        {{ $attributes }}
    >
        <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-1">
            {{-- Nama, label, dan ringkasan paket. --}}
            <span class="flex min-w-0 grow basis-36 flex-col gap-0.5">
                <span class="flex flex-wrap items-center gap-2">
                    <span @class(['text-body-sm-strong', 'text-text-muted' => $disabled, 'text-text-primary' => ! $disabled])>{{ $title }}</span>
                    @if ($tag)
                        <x-feedback.badge>{{ $tag }}</x-feedback.badge>
                    @endif
                </span>
                @if ($description)
                    <span @class(['text-caption', 'text-text-muted' => $disabled, 'text-text-secondary' => ! $disabled])>{{ $description }}</span>
                @endif
            </span>
            {{-- Harga. --}}
            <span class="ml-auto flex shrink-0 flex-col items-end sm:flex-row sm:items-center sm:gap-1">
                <span @class(['text-h4 tabular-nums', 'text-text-muted' => $disabled, 'text-text-primary' => ! $disabled])>{{ \App\Support\Format::rupiah($price) }}</span>
                @if ($price > 0)
                    <span class="text-caption text-text-muted">/ bulan</span>
                @endif
            </span>
        </span>
    </x-form.radio>
</div>
