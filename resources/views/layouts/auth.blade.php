{{--
    Layout auth.
    authVariant 'split' (bawaan): panel kiri 560 + kolom form 560 (P-02, P-03).
    authVariant 'centered': satu kolom 400 di tengah (P-04, P-05, P-07, halaman error).
    TBD: KT-76 dokumen menulis split untuk P-04/P-05/P-07, wireframe menggambar kartu di tengah.

    Section: title, content.
--}}
@extends('layouts.base')

@php
    $isCentered = ($authVariant ?? 'split') === 'centered';
@endphp

@section('body')
    {{-- Versi satu kolom di tengah. --}}
    @if ($isCentered)
        <div class="flex min-h-dvh flex-col">
            <div class="flex h-22 shrink-0 items-center px-4 sm:px-6">
                @unless ($standalone ?? false)
                    <x-action.button variant="ghost" icon="arrow-left" :href="url('/')">Kembali ke beranda</x-action.button>
                @endunless
            </div>

            {{-- Padding bawah setinggi baris atas supaya isi tepat di tengah layar. --}}
            <main class="flex flex-1 items-center justify-center px-4 pb-22">
                {{-- Kartu muncul pelan saat halaman dibuka. --}}
                <div @class(['w-full max-w-100', 'animate-page-enter motion-reduce:animate-none' => \App\Support\GerakHalaman::perlu(request())])>
                    @yield('content')
                </div>
            </main>
        </div>
    @else
        {{-- Versi dua kolom: panel promosi di kiri, form di kanan. --}}
        <div class="flex min-h-dvh bg-bg-surface">
            <div class="sticky top-0 hidden h-dvh shrink-0 overflow-y-auto lg:block lg:w-2/5 xl:w-auth-panel-width">
                <x-public.auth-panel />
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Baris atas: logo di layar sempit; di layar lebar hanya jarak atas, dirapatkan bila layarnya pendek. --}}
                <div class="flex min-h-24 items-center px-6 sm:px-16 lg:pendek:min-h-12">
                    <a href="{{ url('/') }}" class="rounded-sm lg:hidden">
                        <x-navigation.logo />
                    </a>
                </div>

                {{-- Hanya form yang bergerak, panel kiri tetap diam. --}}
                <main @class(['mx-auto w-full max-w-152 flex-1 px-6 pb-12 lg:pendek:pb-6', 'animate-page-enter motion-reduce:animate-none' => \App\Support\GerakHalaman::perlu(request())])>
                    @yield('content')
                </main>
            </div>
        </div>
    @endif
@endsection
