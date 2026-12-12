{{--
    DS/05 Tautan. Figma: bergaris bawah pada Default dan Hover.
    prompt: kalimat pengantar berwarna teks biasa, mis. "Belum punya akun?" (Kartu Auth);
    hanya isi slot yang menjadi tautan. Dengan prompt, atribut tambahan menempel di paragraf.
    tone: brand (warna tautan utama) atau neutral (teks sekunder, untuk tautan "lihat selengkapnya" di dasbor
    Owner dan Super Admin supaya tidak bersaing dengan tombol dan konten utama).
--}}
@props([
    'href',
    'chevron' => false,
    'prompt' => null,
    'tone' => 'brand',
])

@php
    // Warna teks dan panah per nada.
    [$warnaTeks, $warnaPanah] = $tone === 'neutral'
        ? ['text-text-secondary hover:text-text-primary', 'text-icon-secondary']
        : ['text-text-link', 'text-icon-brand'];
@endphp

{{-- Dengan kalimat pengantar atau tautan saja. --}}
@if ($prompt)
    <p {{ $attributes->class('text-body-sm text-text-primary') }}>
        {{ $prompt }}
        <x-action.link :href="$href" :chevron="$chevron" :tone="$tone">{{ $slot }}</x-action.link>
    </p>
@else
    <a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-1 rounded-sm text-body-sm-strong '.$warnaTeks.' pointer-coarse:-my-3 pointer-coarse:py-3') }}>
        <span class="underline">{{ $slot }}</span>
        @if ($chevron)
            <x-icon name="chevron-right" :size="16" class="{{ $warnaPanah }}" />
        @endif
    </a>
@endif
