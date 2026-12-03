{{--
    DS/14 Kartu Auth (P-04, P-05, P-07). icon menggantikan logo untuk state hasil
    (tautan terkirim, berhasil, tautan tidak valid). Slot "footer": tautan di bawah.
--}}
@props([
    'title',
    'description' => null,
    'icon' => null,
    'iconColor' => 'primary',
])

<section {{ $attributes->class('flex w-full flex-col items-center gap-4 rounded-xl border border-border-default bg-bg-surface p-8 text-center') }}>
    {{-- Ikon hasil atau logo. --}}
    @if ($icon)
        <span @class([
            'flex size-16 items-center justify-center rounded-full',
            'bg-primary-subtle text-icon-brand' => $iconColor === 'primary',
            'bg-success-subtle text-icon-success' => $iconColor === 'success',
            'bg-error-subtle text-icon-error' => $iconColor === 'error',
        ])>
            <x-icon :name="$icon" :size="24" />
        </span>
    @else
        <x-navigation.logo variant="mark" />
    @endif

    {{-- Judul dan penjelasan. --}}
    <div class="flex flex-col gap-1">
        <h1 class="text-h4 text-text-primary">{{ $title }}</h1>
        @if ($description)
            <p class="text-body-sm break-words text-text-secondary">{{ $description }}</p>
        @endif
    </div>

    {{-- Isi kartu dan tautan bawah. --}}
    @if ($slot->isNotEmpty())
        <div class="flex w-full flex-col gap-4 text-left">{{ $slot }}</div>
    @endif

    {{ $footer ?? '' }}
</section>
