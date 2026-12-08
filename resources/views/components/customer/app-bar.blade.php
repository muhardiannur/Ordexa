{{-- DS/11 App Bar: halaman Customer selain menu. back-href: tombol kembali; slot action: tombol di kanan. --}}
@props([
    'title',
    'backHref' => null,
])

<header {{ $attributes->class('sticky top-0 z-10 flex h-app-bar-height shrink-0 items-center gap-2 border-b border-border-default bg-bg-surface px-2') }}>
    @if ($backHref)
        <x-action.icon-button icon="arrow-left" label="Kembali" variant="ghost" :size="40" :href="$backHref" />
    @else
        <span class="size-10 shrink-0" aria-hidden="true"></span>
    @endif
    <h1 class="min-w-0 flex-1 truncate text-h4 text-text-primary">{{ $title }}</h1>
    @isset($action)
        {{ $action }}
    @else
        <span class="size-10 shrink-0" aria-hidden="true"></span>
    @endisset
</header>
