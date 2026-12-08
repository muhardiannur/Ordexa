{{--
    DS/11 Layar Error (C-10). variant: qr, tutup, atau nonaktif. Tanpa aksi lanjut.
    description mengganti kalimat bawaan (jam buka kembali pada varian tutup).
--}}
@props([
    'variant' => 'nonaktif',
    'description' => null,
])

@php
    // Ikon, judul, dan penjelasan per jenis. Alasan internal sengaja tidak disebut.
    [$icon, $judul, $teks] = [
        'qr' => ['qr-code', 'Kode QR tidak dikenali', 'Pindai ulang kode QR di meja atau minta bantuan staf.'],
        // teks sendiri: tidak ada di Figma (bila jam buka tidak diketahui)
        'tutup' => ['clock', 'Sedang tutup', 'Silakan datang lagi nanti.'],
        'nonaktif' => ['store', 'Pemesanan belum tersedia', 'Pemesanan online di tempat ini sedang tidak aktif. Silakan pesan langsung ke kasir.'],
    ][$variant];
@endphp

<div {{ $attributes->class('flex w-full flex-1 items-center justify-center px-5 py-20') }}>
    <x-feedback.empty-state :icon="$icon" :title="$judul" :description="$description ?? $teks" />
</div>
