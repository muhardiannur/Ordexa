{{-- DS/14 Header Section (P-01). align: center atau left. --}}
@props([
    'eyebrow',
    'title',
    'description' => null,
    'align' => 'center',
])

<div {{ $attributes->class(['flex flex-col gap-3', 'items-center text-center' => $align === 'center', 'items-start' => $align !== 'center']) }}>
    <p class="text-body-sm-strong text-primary-strong">{{ $eyebrow }}</p>
    <h2 class="text-h2 text-text-primary sm:text-h1">{{ $title }}</h2>
    @if ($description)
        <p class="text-body text-text-secondary">{{ $description }}</p>
    @endif
</div>
