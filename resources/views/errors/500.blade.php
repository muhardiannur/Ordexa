{{-- Halaman error 500. teks sendiri: tidak ada di Figma. Detail galat hanya masuk log. --}}
@extends('errors.page', [
    'errorIcon' => 'circle-alert',
    'errorTitle' => 'Terjadi gangguan',
    'errorDescription' => 'Ada kendala di sistem kami. Coba lagi beberapa saat lagi.',
])
