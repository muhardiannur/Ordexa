{{--
    DS/12 Kartu QR (T-07): QR 96 di kiri, nama dan badge Baru di kanan, ikon salin di kanan atas, tombol ikon di kanan bawah.
    link: alamat menu meja yang disalin.
    qr berasal dari App\Services\QrCode\TableQrGenerator. editClick: ekspresi Alpine untuk membuka modal Ubah.
--}}
@props([
    'name',
    'qr',
    'link',
    'downloadHref',
    'editClick',
    'deleteModal',
    'new' => false,
])

<article
    x-data="{
        tautan: @js($link),

        // Salin tautan meja; cara lama dipakai bila browser menolak clipboard (misalnya tanpa HTTPS).
        async salin() {
            try {
                await navigator.clipboard.writeText(this.tautan);
            } catch (e) {
                this.$refs.salinan.select();
                if (! document.execCommand('copy')) {
                    {{-- teks sendiri: tidak ada di Figma --}}
                    this.$dispatch('toast', { variant: 'error', message: 'Tautan gagal disalin.' });
                    return;
                }
            }
            this.$dispatch('toast', { variant: 'success', message: 'Tautan meja disalin' });
        },
    }"
    {{ $attributes->class('flex gap-3 rounded-lg border border-border-default bg-bg-surface p-3') }}
>
    {{-- Gambar QR dengan jarak putih di sekelilingnya. --}}
    <div class="shrink-0 self-start rounded-md border border-border-default bg-bg-surface p-2">
        <x-data.qr-code variant="table" :svg="$qr" :label="'Kode QR '.$name" />
    </div>

    <div class="flex min-w-0 flex-1 flex-col gap-2">
        {{-- Nama meja sebagai judul, ikon salin sebagai aksi kecil di pojok kanan atas. --}}
        <div class="flex items-center justify-between gap-2">
            <h2 class="min-w-0 truncate text-h4 text-text-primary" title="{{ $name }}">{{ $name }}</h2>
            <x-action.icon-button icon="copy" :label="'Salin tautan '.$name" variant="ghost" class="text-text-muted! opacity-75 hover:text-text-primary! hover:opacity-100" x-on:click="salin()" />
            <input x-ref="salinan" type="text" value="{{ $link }}" readonly tabindex="-1" aria-hidden="true" class="sr-only">
        </div>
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
