{{-- DS/14 Item FAQ. Atribut name yang sama membuat hanya satu yang terbuka (bawaan <details>). --}}
@props([
    'question',
    'open' => false,
    'group' => 'faq',
])

<details name="{{ $group }}" @if ($open) open @endif {{ $attributes->class('group rounded-lg border border-border-default bg-bg-surface') }}>
    <summary class="flex list-none items-center justify-between gap-4 rounded-lg px-6 py-5">
        <span class="text-body-strong text-text-primary">{{ $question }}</span>
        <x-icon name="plus" :size="24" class="text-icon-primary group-open:hidden" />
        <x-icon name="minus" :size="24" class="hidden text-icon-primary group-open:block" />
    </summary>
    <p class="px-6 pb-5 text-body-sm text-text-secondary">{{ $slot }}</p>
</details>
