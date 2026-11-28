{{--
    Halaman SEMENTARA untuk /dashboard (T-01 / P-06, Sprint 2 dan 4) dan /admin (S-01, Sprint 4),
    supaya login punya tujuan. Hapus setelah halaman aslinya dibuat.
--}}
@extends('layouts.dashboard')

@section('title', $title)

@section('content')
    <x-data.card>
        {{-- teks sendiri: tidak ada di Figma --}}
        <x-feedback.empty-state placement="card" icon="layout-dashboard" title="Halaman ini sedang disiapkan" description="Ringkasan akan tampil di sini pada tahap berikutnya." />
    </x-data.card>
@endsection
