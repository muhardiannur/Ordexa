{{--
    DS/12 Header Koneksi POS (T-04). status: terhubung, gagal, nonaktif, belum_terhubung.
    note + caption: keterangan di kanan (masa token, alasan gagal, atau akibat nonaktif).
--}}
@props([
    'status',
    'outlet' => null,
    'since' => null,
    'note' => null,
    'caption' => null,
])

<section {{ $attributes->class('flex w-full flex-wrap items-center gap-4 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    <span class="flex size-12 shrink-0 items-center justify-center rounded-md bg-bg-surface-hover text-icon-secondary">
        <x-icon name="plug" :size="24" />
    </span>

    {{-- Nama penyedia dan status koneksinya. --}}
    <div class="flex min-w-0 grow basis-48 flex-col items-start gap-1">
        {{-- Logo Pawoon sebagai judul; teks alt tetap dibaca pembaca layar. --}}
        <h2><img src="{{ asset('images/logo-pawoon.png') }}" alt="Pawoon POS" width="384" height="84" class="h-5 w-auto"></h2>
        <x-feedback.status-pill-pos :status="$status" :outlet="$outlet" :since="$since" />
    </div>

    {{-- Keterangan kanan, hanya bila ada isinya. --}}
    @if ($note || $caption)
        <div class="flex flex-col gap-0.5 sm:text-right">
            @if ($note)
                <p class="text-body-sm-strong text-text-primary tabular-nums">{{ $note }}</p>
            @endif
            @if ($caption)
                <p class="text-caption text-text-muted">{{ $caption }}</p>
            @endif
        </div>
    @endif
</section>
