{{--
    DS/07 Status Pill POS: satu-satunya penanda koneksi POS.
    Label mengikuti docs/data-dan-status.md 2.6.
--}}
@props([
    'status' => 'belum_terhubung',
    'outlet' => null,
    'since' => null,
])

@php
    // Label dan warna titik per status koneksi.
    [$label, $dotClass] = [
        'terhubung' => ['Terhubung', 'bg-success-main'],
        'gagal' => ['Gagal', 'bg-error-main'],
        'nonaktif' => ['Nonaktif', 'bg-text-muted'],
        'belum_terhubung' => ['Belum terhubung', 'border-control border-border-strong'],
    ][$status] ?? ['Belum terhubung', 'border-control border-border-strong'];

    if ($status === 'terhubung' && $outlet) {
        $label .= " · outlet {$outlet}";
    }
    // Waktu integrasi diputus ikut ditulis bila diketahui.
    if ($status === 'nonaktif' && $since) {
        $label .= " sejak {$since}";
    }
@endphp

<span {{ $attributes->class('inline-flex min-h-6 items-center gap-1.5 rounded-full bg-bg-surface-hover px-2.5 py-1 text-caption text-text-primary') }}>
    <span class="size-2 shrink-0 rounded-full {{ $dotClass }}"></span>
    {{ $label }}
</span>
