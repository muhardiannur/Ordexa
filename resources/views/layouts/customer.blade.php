{{--
    Layout Customer (C-01 s.d. C-13): frame ponsel selebar maksimal 480 di tengah layar.
    Section: title, content. App bar dan bar bawah disusun oleh halaman.
--}}
@extends('layouts.base', ['toastPlatform' => 'customer'])

@section('body')
    <main class="mx-auto flex min-h-dvh w-full max-w-customer-max-width flex-col border-border-default bg-bg-surface frame:border-x">
        @yield('content')
    </main>
@endsection
