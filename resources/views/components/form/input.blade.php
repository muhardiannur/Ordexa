{{--
    DS/06 Input. platform dashboard (44, teks 14) atau customer (52, teks 16).
    size="40" untuk toolbar. Galat diambil dari $errors berdasarkan name.
    type="password" otomatis punya tombol mata untuk melihat sandi.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'tag' => null,
    'helper' => null,
    'helperOnFocus' => false,
    'error' => null,
    'platform' => 'dashboard',
    'size' => null,
    'type' => 'text',
    'value' => null,
    'prefix' => null,
    'suffix' => null,
    'display' => null,
    'disabled' => false,
    'actionLabel' => null,
    'actionHref' => null,
])

@php
    // Nama isian dipakai untuk id dan mencari pesan galat.
    $errorKey = rtrim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id ??= str_replace('.', '-', $errorKey);
    $error ??= isset($errors) ? $errors->first($errorKey) : null;

    $isCustomer = $platform === 'customer';
    $size = (int) ($size ?? ($isCustomer ? 52 : 44));

    // Kata sandi tidak pernah diisi ulang ke halaman.
    $isSandi = $type === 'password';
    $value = $isSandi ? null : old($errorKey, $value);

    // Kolom tanggal, minggu, dan bulan bawaan browser mengikuti bahasa browser dan tidak punya placeholder,
    // jadi teks berbahasa Indonesia (display, atau placeholder selama kosong) digambar menumpang di atasnya.
    $isTanggal = in_array($type, ['date', 'week', 'month'], true);
    $teksTanggal = $isTanggal
        ? ($display ?? (blank($value) ? $attributes->get('placeholder') : null))
        : null;
@endphp

{{-- Label dan pesan diurus komponen field. --}}
<x-form.field :id="$id" :label="$label" :tag="$tag" :helper="$helper" :helper-on-focus="$helperOnFocus" :error="$error" :disabled="$disabled" :action-label="$actionLabel" :action-href="$actionHref">
    {{-- Kolom tanggal: seluruh kotak membuka kalender, ikonnya ikon keluarga Ordexa (bukan ikon bawaan browser). --}}
    <div @if ($isSandi) x-data="{ lihat: false }" @endif @if ($isTanggal && ! $disabled) x-data x-on:click="$refs.tanggal.showPicker?.()" @endif @class([
        'flex items-center gap-2 border bg-bg-surface transition-shadow',
        'px-3' => ! $isSandi,
        'pr-1 pl-3' => $isSandi,
        'focus-within:shadow-focus has-disabled:bg-bg-surface-hover has-aria-invalid:border-error-main',
        'h-10' => $size === 40,
        'h-11' => $size === 44,
        'h-13' => $size === 52,
        'rounded-lg' => $isCustomer,
        'rounded-md' => ! $isCustomer,
        'border-error-main' => $error,
        'border-border-strong focus-within:border-border-focus' => ! $error,
    ])>
        {{-- Teks awalan, misalnya Rp. --}}
        @if ($prefix)
            <span class="text-body-sm text-text-muted">{{ $prefix }}</span>
        @endif

        {{-- Pembungkus supaya teks pengganti tanggal bisa menumpang di atas kolom. Kolom berteks pengganti membuka kalender saat diklik. --}}
        <span class="relative flex h-full min-w-0 flex-1">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($isSandi) x-bind:type="lihat ? 'text' : 'password'" spellcheck="false" autocapitalize="none" @endif
            @if ($value !== null) value="{{ $value }}" @endif
            @disabled($disabled)
            @if ($error) aria-invalid="true" @endif
            @if ($error || $helper) aria-describedby="{{ $id }}-help" @endif
            @if ($isTanggal) x-ref="tanggal" @endif
            {{ $attributes->class([
                'h-full w-full min-w-0 flex-1 bg-transparent outline-hidden placeholder:text-text-muted disabled:text-text-muted',
                'text-text-primary' => $teksTanggal === null,
                'peer text-transparent focus:text-text-primary' => $teksTanggal !== null,
                'text-body' => $isCustomer,
                'text-body-sm pointer-coarse:text-body' => ! $isCustomer,
            ]) }}
        >
        @if ($teksTanggal !== null)
            <span @class(['pointer-events-none absolute inset-y-0 left-0 flex items-center whitespace-nowrap peer-focus:hidden', 'text-text-muted' => blank($value), 'text-text-primary' => filled($value), 'text-body' => $isCustomer, 'text-body-sm' => ! $isCustomer]) aria-hidden="true">{{ $teksTanggal }}</span>
        @endif
        </span>

        {{-- Tombol mata: ikonnya menunjukkan aksi saat diklik (mata untuk melihat, mata dicoret untuk menyembunyikan). --}}
        {{-- teks sendiri: tidak ada di Figma --}}
        @if ($isSandi)
            <button
                type="button"
                class="relative inline-flex size-8 shrink-0 items-center justify-center rounded-md text-icon-secondary transition-colors hover:bg-bg-hover disabled:pointer-events-none disabled:opacity-50 pointer-coarse:after:absolute pointer-coarse:after:-inset-1.5"
                aria-controls="{{ $id }}"
                aria-label="Tampilkan kata sandi"
                title="Tampilkan kata sandi"
                x-bind:aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                x-bind:title="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                x-on:click="lihat = ! lihat"
                @disabled($disabled)
            >
                <span class="flex" x-show="! lihat"><x-icon name="eye" :size="16" /></span>
                <span class="flex" x-show="lihat" x-cloak><x-icon name="eye-off" :size="16" /></span>
            </button>
        @endif

        {{-- Ikon kalender di ujung kanan kolom tanggal. --}}
        @if ($isTanggal)
            <x-icon name="calendar" :size="16" class="pointer-events-none text-icon-secondary" />
        @endif

        {{-- Teks akhiran. --}}
        @if ($suffix)
            <span class="text-body-sm text-text-muted">{{ $suffix }}</span>
        @endif
    </div>
</x-form.field>
