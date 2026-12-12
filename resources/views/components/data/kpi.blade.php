{{-- DS/09 KPI. value sudah diformat pemanggil lewat App\Support\Format. trend: naik (hijau) atau turun (merah) hanya untuk angka perubahan di awal meta, ditampilkan sebagai ikon trending-up/down + angka (tanpa kata Naik/Turun); sisa teks tetap abu-abu. trend "tambah" (hijau) / "kurang" (merah): angka bertanda +/- tetap berupa teks tanpa ikon (dipakai Tenant baru). --}}
@props([
    'label',
    'value',
    'meta' => null,
    'trend' => null,
])

<div {{ $attributes->class('flex min-h-28 flex-col gap-1 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    <p class="text-body-sm text-text-secondary">{{ $label }}</p>
    <p class="text-kpi text-text-primary tabular-nums">{{ $value }}</p>
    @if ($meta)
        @php
            // Tren bertanda: angka "+2" atau "-1" diwarnai tanpa ikon.
            $bertanda = in_array($trend, ['tambah', 'kurang'], true) && preg_match('/^[+-]\d+/', $meta, $tanda) === 1 ? $tanda[0] : null;
            // Angka perubahan di awal meta ("Naik 10%", "Turun 5%", "+1") diganti ikon tren plus angkanya; sisa kalimat tetap abu-abu.
            $berwarna = in_array($trend, ['naik', 'turun'], true) && preg_match('/^(?:(?:Naik|Turun) )?([+-]?\d+%?)/', $meta, $cocok) === 1 ? $cocok : null;
        @endphp
        <p class="flex flex-wrap items-center gap-x-1 text-caption text-text-muted">
            @if ($bertanda)
                <span @class(['text-success-strong' => $trend === 'tambah', 'text-error-strong' => $trend === 'kurang'])>{{ $bertanda }}</span>{{ substr($meta, strlen($bertanda)) }}
            @elseif ($berwarna)
                <span @class(['inline-flex items-center gap-1', 'text-success-strong' => $trend === 'naik', 'text-error-strong' => $trend === 'turun'])>
                    <x-icon :name="$trend === 'naik' ? 'trending-up' : 'trending-down'" :size="16" />
                    <span class="sr-only">{{ $trend === 'naik' ? 'Naik' : 'Turun' }}</span>{{ ltrim($berwarna[1], '+-') }}
                </span>{{ substr($meta, strlen($berwarna[0])) }}
            @else
                {{ $meta }}
            @endif
        </p>
    @endif
</div>
