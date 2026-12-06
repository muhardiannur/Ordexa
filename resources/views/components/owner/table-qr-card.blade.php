{{--
    DS/12 Kartu QR (T-07): QR 96 di kiri, nama dan badge Baru di kanan, tombol ikon di kanan bawah.
    qr berasal dari App\Services\QrCode\TableQrGenerator. editClick: ekspresi Alpine untuk membuka modal Ubah.
--}}
@props([
    'name',
    'qr',
    'downloadHref',
    'editClick',
    'deleteModal',
    'new' => false,
])

<article {{ $attributes->class('flex gap-3 rounded-lg border border-border-default bg-bg-surface p-3') }}>
    {{-- Gambar QR dengan jarak putih di sekelilingnya. --}}
    <div class="shrink-0 self-start rounded-md border border-border-default bg-bg-surface p-2">
        <x-data.qr-code variant="table" :svg="$qr" :label="'Kode QR '.$name" />
    </div>

    <div class="flex min-w-0 flex-1 flex-col gap-2">
        <h2 class="truncate text-h4 text-text-primary" title="{{ $name }}">{{ $name }}</h2>
        @if ($new)
            <x-feedback.badge color="primary" class="self-start">Baru</x-feedback.badge>
        @endif

        {{-- Ubah, unduh, dan hapus. --}}
        <div class="mt-auto flex justify-end gap-1">
            <x-action.icon-button icon="pencil" :label="'Ubah '.$name" x-data x-on:click="{{ $editClick }}" />
            <x-action.icon-button icon="download" :label="'Unduh QR '.$name" :href="$downloadHref" download x-data x-on:click="$dispatch('toast', { variant: 'success', message: 'Kode QR berhasil diunduh' })" />
            <x-action.icon-button icon="trash-2" :label="'Hapus '.$name" variant="danger-outline" x-data x-on:click="$dispatch('open-modal', '{{ $deleteModal }}')" />
        </div>
    </div>
</article>
