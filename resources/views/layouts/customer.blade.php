{{--
    Layout Customer (C-01 s.d. C-13): frame ponsel selebar maksimal 480 di tengah layar.
    Section: title, content. App bar dan bar bawah disusun oleh halaman.
--}}
@extends('layouts.base', ['toastPlatform' => 'customer'])

@section('body')
    {{-- Isi hanya memudar masuk, tanpa geser, supaya bar bawah tidak ikut bergerak. --}}
    <main @class(['mx-auto flex min-h-dvh w-full max-w-customer-max-width flex-col border-border-default bg-bg-surface frame:border-x', 'animate-page-fade motion-reduce:animate-none' => \App\Support\GerakHalaman::perlu(request())])>
        @yield('content')
    </main>
@endsection
