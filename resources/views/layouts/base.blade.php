{{--
    Kerangka HTML bersama. Halaman tidak meng-extend file ini langsung; pakai
    layouts.public, layouts.auth, layouts.dashboard, atau layouts.customer.

    Toast dirender di sini, sekali, dari session('toast') = ['variant' => ..., 'message' => ...].
    standalone (halaman error): tanpa toast dan tanpa akses session.
--}}
@php
    $standalone ??= false;
@endphp
<!DOCTYPE html>
<html lang="id">
    {{-- Judul tab, ikon, dan file CSS serta JavaScript. --}}
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @unless ($standalone)
            <meta name="csrf-token" content="{{ csrf_token() }}">
        @endunless
        @hasSection('title')
            <title>@yield('title') · Ordexa</title>
        @else
            <title>Ordexa</title>
        @endif
        {{-- Ikon tab: logo Mark. --}}
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/favicon.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh">
        {{-- Isi halaman dari layout turunan. --}}
        @yield('body')

        @unless ($standalone)
            @php
                $toast = session('toast');
                $toast = is_array($toast) ? $toast : [];
                $toastVariant = in_array($toast['variant'] ?? null, ['success', 'error', 'warning', 'info'], true)
                    ? $toast['variant']
                    : 'info';
            @endphp
            <x-feedback.toast
                :variant="$toastVariant"
                :message="$toast['message'] ?? null"
                :platform="$toastPlatform ?? 'dashboard'"
                :bottom="$toastBawah ?? false"
            />
        @endunless
    </body>
</html>
