{{-- DS/14 Stepper Registrasi: langkah aktif 1 atau 2. Dipakai P-02, P-03, dan langkah koneksi T-04 (steps dan label diganti). --}}
@props([
    'current' => 1,
    'steps' => [1 => 'Akun & Usaha', 2 => 'Paket & Pembayaran'],
    // teks sendiri: tidak ada di Figma (label pembaca layar)
    'label' => 'Langkah pendaftaran',
])

@php
    $current = (int) $current;
@endphp

<ol aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap items-center gap-3') }}>
    @foreach ($steps as $number => $label)
        {{-- Garis penghubung antar langkah. --}}
        @if (! $loop->first)
            <li aria-hidden="true" @class(['h-0.5 w-6 sm:w-26', 'bg-success-main' => $current >= $number, 'bg-border-default' => $current < $number])></li>
        @endif
        {{-- Nomor atau centang, lalu nama langkah. --}}
        <li class="flex items-center gap-2" @if ($current === $number) aria-current="step" @endif>
            <span @class([
                'flex size-7 shrink-0 items-center justify-center rounded-full text-body-sm-strong',
                'bg-success-main text-text-on-primary' => $current > $number,
                'bg-primary-default text-text-on-primary' => $current === $number,
                'border border-border-strong bg-bg-surface text-text-muted' => $current < $number,
            ])>
                @if ($current > $number)
                    <x-icon name="check" :size="16" />
                    {{-- teks sendiri: tidak ada di Figma --}}
                    <span class="sr-only">Selesai:</span>
                @else
                    {{ $number }}
                @endif
            </span>
            <span @class([
                'text-body-sm-strong text-text-primary' => $current === $number,
                'text-label text-text-primary' => $current > $number,
                'text-label text-text-muted' => $current < $number,
            ])>{{ $label }}</span>
        </li>
    @endforeach
</ol>
