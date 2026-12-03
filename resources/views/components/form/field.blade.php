{{--
    DS/06 bagian dari Input: label, tag, kontrol (slot), helper atau pesan galat.
    Id pesan: {id}-help, dipakai kontrol untuk aria-describedby.
--}}
@props([
    'id',
    'label' => null,
    'tag' => null,
    'helper' => null,
    'helperOnFocus' => false,
    'error' => null,
    'disabled' => false,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->class(['group flex w-full flex-col gap-2', 'relative' => $helperOnFocus, 'opacity-60' => $disabled]) }}>
    {{-- Baris label. --}}
    @if ($label)
        <div class="flex items-center gap-2">
            <label for="{{ $id }}" class="text-label text-text-primary">{{ $label }}</label>
            @if ($tag)
                <span class="text-caption text-text-muted">{{ $tag }}</span>
            @endif
            {{-- Tautan di ujung baris label, misalnya "Lupa kata sandi?" (P-04). Tanpa garis bawah (design.md 8.1). --}}
            @if ($actionLabel && $actionHref)
                <a href="{{ $actionHref }}" class="ml-auto rounded-sm text-body-sm-strong text-text-link pointer-coarse:-my-3 pointer-coarse:py-3">{{ $actionLabel }}</a>
            @endif
        </div>
    @endif

    {{ $slot }}

    {{-- Pesan galat menggantikan teks bantuan. --}}
    @if ($error)
        <p id="{{ $id }}-help" class="text-caption text-error-strong">{{ $error }}</p>
    @elseif ($helper)
        {{-- helperOnFocus: tampil hanya saat isian aktif, melayang di jarak bawah isian. Tidak memakan
             tempat dan tidak menggeser tombol saat diklik. Jarak ke elemen berikutnya minimal 20px. --}}
        <p id="{{ $id }}-help" @class(['text-caption text-text-muted', 'invisible absolute inset-x-0 top-full mt-1 group-focus-within:visible' => $helperOnFocus])>{{ $helper }}</p>
    @endif
</div>
