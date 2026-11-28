{{-- DS/08 Logo Ordexa. Aset asli dari Figma. lockup: tinggi 32. mark: ruang sempit. --}}
@props([
    'variant' => 'lockup',
])

@if ($variant === 'mark')
    <img src="{{ asset('images/logo-mark.png') }}" alt="Ordexa" width="481" height="470" {{ $attributes->class('h-10 w-auto shrink-0') }}>
@else
    <img src="{{ asset('images/logo-lockup.png') }}" alt="Ordexa" width="512" height="149" {{ $attributes->class('h-8 w-auto shrink-0') }}>
@endif
