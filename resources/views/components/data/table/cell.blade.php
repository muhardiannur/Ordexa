{{--
    DS/09 Sel Tabel. Variasi Figma: text, stacked, menu, number, badge, pos-success,
    pos-failed, pos-sending, toggle, icon-actions, menu-actions, checkbox, code.
    stacked, menu, dan code memakai primary + secondary; sisanya memakai slot.
    "Terkirim ke POS" berupa teks, bukan badge.
--}}
@props([
    'variant' => 'text',
    'primary' => null,
    'secondary' => null,
    'photo' => null,
])

@php
    // Angka dan tombol aksi rata kanan.
    $isRight = in_array($variant, ['number', 'icon-actions', 'menu-actions'], true);
@endphp

<td {{ $attributes->class([
    'h-16 px-4 py-2',
    'text-right' => $isRight,
    'w-12' => $variant === 'checkbox',
    'text-body-sm text-text-primary' => in_array($variant, ['text', 'badge', 'toggle', 'checkbox', 'icon-actions', 'menu-actions'], true),
    'text-label whitespace-nowrap text-text-primary tabular-nums' => $variant === 'number',
    'text-body-sm text-text-secondary' => $variant === 'pos-success',
    'text-body-sm-strong text-error-strong' => $variant === 'pos-failed',
    'text-body-sm text-info-strong' => $variant === 'pos-sending',
]) }}>
    {{-- Isi sel mengikuti jenisnya. --}}
    @switch($variant)
        @case('stacked')
        @case('code')
            <div class="flex flex-col gap-0.5">
                <span class="whitespace-nowrap text-text-primary {{ $variant === 'code' ? 'text-mono' : 'text-label' }}">{{ $primary }}</span>
                @if ($secondary)
                    <span class="text-caption text-text-muted tabular-nums">{{ $secondary }}</span>
                @endif
                {{ $slot }}
            </div>
            @break

        @case('menu')
            <div class="flex items-center gap-3">
                <x-data.menu-photo :size="40" :src="$photo" />
                <div class="flex min-w-0 flex-col gap-0.5">
                    <span class="text-label text-text-primary">{{ $primary }}</span>
                    @if ($secondary)
                        <span class="text-caption text-text-muted">{{ $secondary }}</span>
                    @endif
                    {{ $slot }}
                </div>
            </div>
            @break

        @case('icon-actions')
        @case('menu-actions')
            <div class="flex items-center justify-end gap-2">{{ $slot }}</div>
            @break

        @case('pos-success')
            {{ $slot->isNotEmpty() ? $slot : 'Berhasil' }}
            @break

        @case('pos-failed')
            {{ $slot->isNotEmpty() ? $slot : 'Gagal' }}
            @break

        @case('pos-sending')
            {{ $slot->isNotEmpty() ? $slot : 'Mengirim…' }}
            @break

        @default
            {{ $slot }}
    @endswitch
</td>
