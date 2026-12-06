{{-- DS/12 Empty State Menu (T-05). POS terhubung: impor atau manual. Belum terhubung: manual saja dan tautan ke T-04. --}}
@props([
    'createHref',
    'posHref',
    'posConnected' => false,
    'quotaFull' => false,
])

<div {{ $attributes->class('flex w-full flex-col items-center rounded-lg border border-dashed border-border-strong py-6') }}>
    <x-feedback.empty-state icon="utensils" title="Belum ada menu">
        <p class="max-w-80 text-body-sm text-text-secondary">
            {{ $posConnected ? 'Impor produk dari Pawoon atau tambah menu sendiri.' : 'Tambah menu sendiri, atau hubungkan POS Kasir untuk impor dari Pawoon.' }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3">
            @if ($posConnected)
                <x-action.button :disabled="$quotaFull" x-data x-on:click="$dispatch('open-modal', 'impor-menu')">Impor dari Pawoon</x-action.button>
            @endif
            <x-action.button :variant="$posConnected ? 'secondary' : 'primary'" :href="$createHref" :disabled="$quotaFull">Tambah Manual</x-action.button>
        </div>

        @unless ($posConnected)
            <a href="{{ $posHref }}" class="inline-flex items-center gap-1 rounded-sm text-body-sm-strong text-text-link hover:underline pointer-coarse:py-2">
                Hubungkan POS Kasir
                <x-icon name="chevron-right" :size="16" class="text-icon-brand" />
            </a>
        @endunless
    </x-feedback.empty-state>
</div>
