{{--
    Layout publik (P-01): navbar publik, isi halaman, footer.
    Section: title, content. Setiap section halaman mengatur padding sendiri.
--}}
@extends('layouts.base')

@section('body')
    <div class="flex min-h-dvh flex-col bg-bg-surface">
        {{-- Navbar atas. --}}
        <x-navigation.public-navbar />

        <main class="flex-1">
            @yield('content')
        </main>

        {{-- Footer bawah. --}}
        <x-public.footer />
    </div>
@endsection
