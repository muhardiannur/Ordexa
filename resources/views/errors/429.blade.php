{{-- Halaman error 429. teks sendiri: tidak ada di Figma. --}}
@extends('errors.page', [
    'errorIcon' => 'clock',
    'errorTitle' => 'Terlalu banyak percobaan',
    'errorDescription' => 'Tunggu sebentar, lalu coba lagi.',
])
