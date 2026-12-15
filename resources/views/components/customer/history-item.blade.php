{{--
    DS/11 Item Riwayat (C-11 dan daftar pesanan berjalan B-09). detail: tanggal, jam, dan metode.
    status: lunas atau dibatalkan. Untuk pesanan berjalan isi badge (label pelacak) dan color.
--}}
@props([
    'href',
    'code',
    'detail',
    'total',
    'status' => null,
    'badge' => null,
    'color' => null,
])

<a href="{{ $href }}" {{ $attributes->class('flex w-full items-center gap-3 rounded-lg border border-border-default bg-bg-surface p-4 hover:bg-bg-hover') }}>
    <span class="flex min-w-0 flex-1 flex-col items-start gap-2">
        <span class="text-mono text-text-primary">{{ $code }}</span>
        <span class="text-caption text-text-muted tabular-nums">{{ $detail }}</span>
        <x-feedback.badge :color="$color ?? ($status === 'lunas' ? 'success' : 'error')">{{ $badge ?? ($status === 'lunas' ? 'Lunas' : 'Dibatalkan') }}</x-feedback.badge>
    </span>
    <span class="text-body-sm-strong text-text-primary tabular-nums">{{ \App\Support\Format::rupiah($total) }}</span>
    <x-icon name="chevron-right" :size="20" class="text-icon-secondary" />
</a>
