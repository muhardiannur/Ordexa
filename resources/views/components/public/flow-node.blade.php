{{--
    DS/14 Node Alur (section Integrasi POS). highlighted mengikuti kotak gelap di wireframe.
    TBD: KT-83 Figma DS belum punya varian sorot.
--}}
@props([
    'title',
    'description' => null,
    'highlighted' => false,
])

<div {{ $attributes->class([
    'flex w-full flex-col gap-0.5 rounded-lg border px-5 py-3',
    'border-bg-inverse bg-bg-inverse' => $highlighted,
    'border-border-default bg-bg-surface' => ! $highlighted,
]) }}>
    <p @class(['text-body-sm-strong', 'text-text-inverse' => $highlighted, 'text-text-primary' => ! $highlighted])>{{ $title }}</p>
    @if ($description)
        <p @class(['text-caption', 'text-text-inverse' => $highlighted, 'text-text-muted' => ! $highlighted])>{{ $description }}</p>
    @endif
</div>
