{{-- Halaman error 403. teks sendiri: tidak ada di Figma. Pesan exception sengaja tidak ditampilkan. --}}
@extends('errors.page', [
    'errorIcon' => 'lock',
    'errorTitle' => 'Akses ditolak',
    'errorDescription' => 'Akun ini tidak punya izin untuk membuka halaman tersebut.',
])
