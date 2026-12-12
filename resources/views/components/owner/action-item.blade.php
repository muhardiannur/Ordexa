{{-- DS/11 Item Perlu Tindakan (T-01): ikon info, kalimat, dan tautan aksi di kanan. tone: warning (biasa) atau error (langganan hampir atau sudah berakhir). --}}
@props([
    'href',
    'actionLabel',
    'tone' => 'warning',
])

@php
    // Warna ikon dan kalimat per tingkat.
    [$warnaIkon, $warnaTeks] = $tone === 'error'
        ? ['text-icon-error', 'text-error-strong']
        : ['text-icon-warning', 'text-warning-strong'];
@endphp

<div {{ $attributes->class('flex items-center gap-3 border-b border-border-default px-card-padding py-3 last:border-b-0') }}>
    <x-icon name="info" class="shrink-0 {{ $warnaIkon }}" />
    <p class="min-w-0 flex-1 text-body-sm {{ $warnaTeks }}">{{ $slot }}</p>
    <x-action.link :href="$href" :chevron="true" tone="neutral" class="shrink-0">{{ $actionLabel }}</x-action.link>
</div>
