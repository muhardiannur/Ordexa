{{--
    DS/14 Node Alur (section Integrasi POS). highlighted mengikuti kotak gelap di wireframe.
    logo: path gambar pengganti judul; judul tetap menjadi teks alt.
    TBD: KT-83 Figma DS belum punya varian sorot.
--}}
@props([
    'title',
    'description' => null,
    'highlighted' => false,
    'logo' => null,
])

<div {{ $attributes->class([
    'flex w-full flex-col gap-0.5 rounded-lg border px-5 py-3',
    'border-bg-inverse bg-bg-inverse' => $highlighted,
    'border-border-default bg-bg-surface' => ! $highlighted,
]) }}>
    {{-- Judul berupa logo bila ada, selain itu teks biasa. --}}
    @if ($logo)
        <p><img src="{{ asset($logo) }}" alt="{{ $title }}" width="384" height="84" class="h-5 w-auto"></p>
    @else
        <p @class(['text-body-sm-strong', 'text-text-inverse' => $highlighted, 'text-text-primary' => ! $highlighted])>{{ $title }}</p>
    @endif
    @if ($description)
        <p @class(['text-caption', 'text-text-inverse' => $highlighted, 'text-text-muted' => ! $highlighted])>{{ $description }}</p>
    @endif
</div>
