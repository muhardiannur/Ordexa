{{-- DS/12 Kartu Langkah Setup (P-06). status: selesai, berikutnya (langkah pertama yang belum), belum. --}}
@props([
    'number',
    'title',
    'description',
    'status' => 'belum',
    'actionLabel',
    'actionHref',
])

@php
    $selesai = $status === 'selesai';
    $berikutnya = $status === 'berikutnya';
@endphp

<li {{ $attributes->class([
    'flex min-h-22 w-full flex-wrap items-center gap-4 rounded-lg border bg-bg-surface px-card-padding py-4',
    'border-primary-default' => $berikutnya,
    'border-border-default' => ! $berikutnya,
]) }}>
    {{-- Centang bila selesai, selain itu nomor langkah. --}}
    @if ($selesai)
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-success-main text-icon-on-primary">
            <x-icon name="check" />
        </span>
    @else
        <span @class([
            'flex size-8 shrink-0 items-center justify-center rounded-full border text-body-sm-strong tabular-nums',
            'border-primary-default text-primary-strong' => $berikutnya,
            'border-border-strong text-text-muted' => ! $berikutnya,
        ]) aria-hidden="true">{{ $number }}</span>
    @endif

    {{-- Judul dan penjelasan langkah. --}}
    <div class="flex min-w-0 grow basis-60 flex-col gap-1">
        <h3 @class(['text-body-strong', $status === 'belum' ? 'text-text-secondary' : 'text-text-primary'])>{{ $title }}</h3>
        <p class="text-body-sm text-text-secondary">{{ $description }}</p>
    </div>

    {{-- Tanda selesai dan tombol menuju halaman langkahnya. --}}
    <div class="flex items-center gap-6 max-sm:w-full">
        @if ($selesai)
            <x-feedback.badge color="success">Selesai</x-feedback.badge>
        @endif
        <x-action.button :href="$actionHref" :variant="$berikutnya ? 'primary' : 'secondary'" class="w-35 max-sm:flex-1">{{ $actionLabel }}</x-action.button>
    </div>
</li>
