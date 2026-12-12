{{--
    DS/12 Aksi Header Menu (T-05). Impor membuka modal "impor-menu".
    posConnected false: tombol impor mati dengan tautan ke Pengaturan POS Kasir. quotaFull mematikan Tambah Menu.
--}}
@props([
    'createHref',
    'posHref',
    'posConnected' => false,
    'quotaFull' => false,
])

<div {{ $attributes->class('flex flex-col items-end gap-1') }}>
    <div class="flex flex-wrap items-center justify-end gap-3">
        <x-action.button variant="secondary" class="w-44" :disabled="! $posConnected" x-data x-on:click="$dispatch('open-modal', 'impor-menu')">Impor dari Pawoon</x-action.button>
        <x-action.button icon="plus" :href="$createHref" :disabled="$quotaFull">Tambah Menu</x-action.button>
    </div>

    @unless ($posConnected)
        {{-- teks sendiri: tidak ada di Figma --}}
        <p class="text-caption text-text-muted">
            Impor butuh POS terhubung.
            <a href="{{ $posHref }}" class="rounded-sm text-caption-strong text-text-secondary hover:text-text-primary hover:underline">Hubungkan POS Kasir</a>
        </p>
    @endunless
</div>
