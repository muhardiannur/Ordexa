{{-- DS/11 Langkah Tracker. state: selesai, sekarang, atau belum. Langkah terakhir tanpa garis. --}}
@props([
    'label',
    'time' => null,
    'state' => 'belum',
    'last' => false,
])

<li {{ $attributes->class('flex min-h-16 w-full gap-4') }} @if ($state === 'sekarang') aria-current="step" @endif>
    {{-- Titik penanda dan garis ke langkah berikutnya. --}}
    <span class="flex w-4 shrink-0 flex-col items-center" aria-hidden="true">
        <span @class([
            'size-4 shrink-0 rounded-full',
            'bg-success-main' => $state === 'selesai',
            'bg-info-main ring-4 ring-info-subtle' => $state === 'sekarang',
            'border-2 border-border-strong bg-bg-surface' => $state === 'belum',
        ])></span>
        @unless ($last)
            <span @class(['w-0.5 flex-1', $state === 'selesai' ? 'bg-success-main' : 'bg-border-default'])></span>
        @endunless
    </span>
    <span class="flex min-w-0 flex-1 flex-col gap-1">
        <span @class([
            'text-label text-text-primary' => $state === 'selesai',
            'text-body-sm-strong text-text-primary' => $state === 'sekarang',
            'text-label text-text-muted' => $state === 'belum',
        ])>{{ $label }}</span>
        @if ($time !== null && $state !== 'belum')
            <span class="text-caption text-text-muted tabular-nums">{{ $time }}</span>
        @endif
    </span>
</li>
