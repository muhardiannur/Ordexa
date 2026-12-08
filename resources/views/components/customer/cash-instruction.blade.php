{{-- DS/11 Instruksi Tunai (C-06): kartu kode pesanan untuk ditunjukkan ke kasir. --}}
@props([
    'code',
    'table',
    'tenant',
    'codeLabel' => 'Kode pesanan',
])

<div {{ $attributes->class('flex w-full flex-col items-center gap-2 rounded-lg border border-dashed border-border-strong bg-bg-surface p-5 text-center') }}>
    <p class="text-caption text-text-muted">{{ $codeLabel }}</p>
    <p class="text-mono-h1 text-text-primary">{{ $code }}</p>
    <p class="text-caption text-text-muted">{{ $table }} · {{ $tenant }}</p>
</div>
