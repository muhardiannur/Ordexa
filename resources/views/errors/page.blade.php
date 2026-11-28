{{--
    Kerangka halaman error umum: layout auth + empty-state.
    Tidak digambar di Figma (keputusan 24 Nov 2026). Tanpa akses session atau database.
--}}
@extends('layouts.auth', ['authVariant' => 'centered', 'standalone' => true])

@section('title', $errorTitle)

@section('content')
    <x-feedback.empty-state :icon="$errorIcon" :title="$errorTitle" :description="$errorDescription">
        <x-slot:action>
            {{-- teks sendiri: tidak ada di Figma --}}
            <x-action.button :href="$errorActionHref ?? url('/')">{{ $errorActionLabel ?? 'Kembali ke Beranda' }}</x-action.button>
        </x-slot:action>
    </x-feedback.empty-state>
@endsection
