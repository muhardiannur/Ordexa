{{-- DS/14 Kartu Cara Kerja (P-01). Dipakai di dalam <ol>. Gambar berasio 3:2. --}}
@props([
    'number',
    'title',
    'image' => null,
])

<li {{ $attributes->class('flex flex-col gap-3') }}>
    <div class="flex aspect-3/2 items-center justify-center overflow-hidden rounded-xl bg-bg-surface-hover text-icon-muted">
        @if ($image)
            <img src="{{ $image }}" alt="" class="size-full object-cover" loading="lazy">
        @else
            <x-icon name="image" :size="32" />
        @endif
    </div>
    <p class="text-body-sm-strong text-primary-strong tabular-nums">{{ $number }}</p>
    <h3 class="text-h4 text-text-primary">{{ $title }}</h3>
    <p class="text-body-sm text-text-secondary">{{ $slot }}</p>
</li>
