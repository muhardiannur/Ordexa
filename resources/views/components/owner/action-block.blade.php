{{--
    DS/11 Blok Perlu Tindakan (T-01): maksimal 3 item di slot (x-owner.action-item).
    Slot kosong = varian Kosong "Semua beres" (diputuskan 25 Nov 2026, I-10).
--}}
@props([
    'count' => 0,
])

<section {{ $attributes->class('overflow-hidden rounded-lg border border-border-default bg-bg-surface') }}>
    {{-- Judul dan jumlah hal yang perlu diperiksa. --}}
    <div class="flex items-center justify-between gap-3 border-b border-border-default px-card-padding py-3">
        <h2 class="text-h4 text-text-primary">Perlu tindakan</h2>
        @if ($count > 0)
            <p class="text-caption text-text-muted">{{ $count }} hal perlu diperiksa</p>
        @endif
    </div>

    {{-- Daftar item atau pesan kosong. --}}
    @if ($count > 0)
        {{ $slot }}
    @else
        <p class="px-card-padding py-3 text-body-sm text-text-secondary">Semua beres. Tidak ada yang perlu ditindak.</p>
    @endif
</section>
