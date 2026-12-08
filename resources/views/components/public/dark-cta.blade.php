{{-- DS/14 CTA Gelap (P-01). Deskripsi text-inverse 60% (design.md 1.17.24). --}}
@props([
    'title',
    'description',
    'primaryLabel',
    'primaryHref',
    'secondaryLabel' => null,
    'secondaryHref' => null,
])

<section {{ $attributes->class('flex flex-col items-center gap-4 bg-bg-inverse px-4 py-25 text-center') }}>
    <h2 class="text-h2 text-text-inverse sm:text-h1">{{ $title }}</h2>
    <p class="max-w-180 text-body text-text-inverse/60">{{ $description }}</p>
    <div class="flex flex-wrap items-center justify-center gap-4 pt-4">
        <x-action.button :size="52" :href="$primaryHref" class="w-44">{{ $primaryLabel }}</x-action.button>
        @if ($secondaryLabel)
            <a href="{{ $secondaryHref }}" class="inline-flex h-13 w-44 items-center justify-center rounded-lg border border-text-inverse text-body-strong text-text-inverse">{{ $secondaryLabel }}</a>
        @endif
    </div>
</section>
