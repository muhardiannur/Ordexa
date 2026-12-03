{{-- DS/04 Ikon. SVG Lucide di resources/svg/icons/. --}}
@props([
    'name',
    'size' => 20,
])

@php
    // Nama ikon diperiksa supaya tidak bisa membaca file lain.
    if (! preg_match('/^[a-z0-9-]+$/', $name) || ! is_file($path = resource_path("svg/icons/{$name}.svg"))) {
        throw new InvalidArgumentException("Ikon [{$name}] tidak ada di resources/svg/icons.");
    }

    // Ukuran null: dipakai saat pemanggil mengatur ukuran sendiri lewat class.
    $sizeClass = [
        12 => 'size-3',
        14 => 'size-3.5',
        16 => 'size-4',
        20 => 'size-5',
        24 => 'size-6',
        26 => 'size-6.5',
        32 => 'size-8',
        40 => 'size-10',
    ][(int) $size] ?? null;

    // Class dan atribut ditempel ke tag svg.
    $svgAttributes = $attributes
        ->class(['shrink-0', $sizeClass])
        ->merge(['aria-hidden' => 'true', 'focusable' => 'false', 'data-icon' => $name]);
@endphp

{!! \Illuminate\Support\Str::replaceFirst('<svg ', '<svg '.$svgAttributes.' ', trim(file_get_contents($path))) !!}
