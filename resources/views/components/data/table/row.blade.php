{{-- DS/09 Baris Tabel. marker: new (pesanan baru) atau failed (gagal terkirim). --}}
@props([
    'marker' => null,
])

<tr {{ $attributes->class([
    'border-b border-border-default transition-colors last:border-b-0',
    'bg-bg-surface hover:bg-bg-hover' => $marker === null,
    '*:first:relative *:first:before:absolute *:first:before:inset-y-0 *:first:before:left-0 *:first:before:w-0.75' => $marker !== null,
    'bg-primary-subtle *:first:before:bg-primary-default' => $marker === 'new',
    'bg-error-subtle *:first:before:bg-error-main' => $marker === 'failed',
]) }}>
    {{ $slot }}
</tr>
