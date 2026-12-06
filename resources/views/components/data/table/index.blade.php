{{--
    DS/09 Tabel. Slot "head": sel header; slot utama: baris; slot "footer": pagination.
    Tabel lebar digulir horizontal di dalam kontainer. Sel satu baris seperti di Figma;
    teks panjang dipotong halaman dengan "block max-w-… truncate".
--}}
@props([
    'caption',
])

<div {{ $attributes->class('w-full overflow-hidden rounded-lg border border-border-default bg-bg-surface') }}>
    {{-- Tabel bisa digeser menyamping di layar sempit. relative menahan teks tersembunyi (sr-only) di dalam area gulir. --}}
    <div class="relative overflow-x-auto">
        <table class="w-full border-collapse text-left whitespace-nowrap">
            <caption class="sr-only">{{ $caption }}</caption>
            @isset($head)
                <thead>
                    <tr>{{ $head }}</tr>
                </thead>
            @endisset
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    {{-- Tempat pagination. --}}
    {{ $footer ?? '' }}
</div>
