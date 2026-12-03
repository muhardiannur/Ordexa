{{--
    DS/05 Tautan. Figma: bergaris bawah pada Default dan Hover.
    prompt: kalimat pengantar berwarna teks biasa, mis. "Belum punya akun?" (Kartu Auth);
    hanya isi slot yang menjadi tautan. Dengan prompt, atribut tambahan menempel di paragraf.
--}}
@props([
    'href',
    'chevron' => false,
    'prompt' => null,
])

{{-- Dengan kalimat pengantar atau tautan saja. --}}
@if ($prompt)
    <p {{ $attributes->class('text-body-sm text-text-primary') }}>
        {{ $prompt }}
        <x-action.link :href="$href" :chevron="$chevron">{{ $slot }}</x-action.link>
    </p>
@else
    <a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-1 rounded-sm text-body-sm-strong text-text-link pointer-coarse:-my-3 pointer-coarse:py-3') }}>
        <span class="underline">{{ $slot }}</span>
        @if ($chevron)
            <x-icon name="chevron-right" :size="16" class="text-icon-brand" />
        @endif
    </a>
@endif
