{{--
    Layout publik (P-01): navbar publik, isi halaman, footer.
    Section: title, content. Setiap section halaman mengatur padding sendiri.
--}}
@extends('layouts.base')

@section('body')
    <div class="flex min-h-dvh flex-col bg-bg-surface">
        {{-- Navbar atas. --}}
        <x-navigation.public-navbar />

        {{-- Isi halaman muncul pelan saat dibuka, navbar dan footer tetap diam. --}}
        <main @class(['flex-1', 'animate-page-enter motion-reduce:animate-none' => \App\Support\GerakHalaman::perlu(request())])>
            @yield('content')
        </main>

        {{-- Footer bawah. --}}
        <x-public.footer />
    </div>
@endsection
