{{--
    DS/12 Pratinjau Tambah Meja (modal T-07): nama meja yang akan dibuat dan sisa kuota di bawahnya.
    expression: ekspresi Alpine berisi daftar atau rentang nama; slot: keterangan sisa kuota.
--}}
@props([
    'expression',
])

<div {{ $attributes->class('flex flex-col gap-2') }}>
    <div class="flex flex-col gap-1 rounded-lg bg-bg-surface-hover p-3" aria-live="polite">
        <p class="text-caption text-text-secondary">Meja baru</p>
        <p class="text-body-sm-strong text-text-primary tabular-nums" x-text="{{ $expression }}">-</p>
    </div>
    <p class="text-caption text-text-muted">{{ $slot }}</p>
</div>
