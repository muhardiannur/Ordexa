{{-- Halaman error 419 (token CSRF kedaluwarsa). teks sendiri: tidak ada di Figma. --}}
@php
    // Kembali ke halaman asal hanya bila masih di aplikasi ini; Referer luar diabaikan.
    $previous = url()->previous();
    $isInternal = str_starts_with($previous.'/', rtrim(url('/'), '/').'/');
@endphp
@extends('errors.page', [
    'errorIcon' => 'clock',
    'errorTitle' => 'Halaman sudah kedaluwarsa',
    'errorDescription' => 'Halaman ini terlalu lama terbuka. Muat ulang, lalu coba lagi.',
    'errorActionLabel' => 'Muat Ulang Halaman',
    'errorActionHref' => $isInternal ? $previous : url('/'),
])
