{{-- Halaman error 404. teks sendiri: tidak ada di Figma. --}}
@extends('errors.page', [
    'errorIcon' => 'search',
    'errorTitle' => 'Halaman tidak ditemukan',
    'errorDescription' => 'Alamatnya mungkin salah ketik, atau halamannya sudah dipindahkan.',
])
