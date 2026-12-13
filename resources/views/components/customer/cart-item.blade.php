{{--
    DS/11 Cart Item (C-03). Jumlah dan hapus langsung dikirim ke server.
    note-sheet: nama bottom sheet untuk mengisi catatan. error: item ini tidak bisa dipesan apa adanya.
    max: batas tombol tambah. stock: sisa porsi di POS (KT-117), null bila tidak dibatasi.
--}}
@props([
    'name',
    'photo' => null,
    'options' => '',
    'note' => null,
    'price' => null,
    'quantity',
    'max' => 99,
    'stock' => null,
    'noteSheet',
    'updateUrl',
    'destroyUrl',
    'error' => null,
])

<article x-data {{ $attributes->class('flex w-full items-start gap-4 border-b border-border-default bg-bg-surface px-5 py-5') }}>
    <x-data.menu-photo :size="64" :src="$photo" />

    <div class="flex min-w-0 flex-1 flex-col gap-2">
        <h2 class="text-label text-text-primary">{{ $name }}</h2>
        @if ($options !== '')
            <p class="text-caption text-text-secondary">{{ $options }}</p>
        @endif

        {{-- Catatan bisa diketuk untuk diubah. --}}
        <button type="button" x-on:click="$dispatch('open-modal', @js($noteSheet))" @class(['relative self-start text-left text-caption break-words pointer-coarse:after:absolute pointer-coarse:after:-inset-x-2 pointer-coarse:after:-inset-y-3.5', $note ? 'text-text-muted' : 'text-text-link'])>
            {{ $note ? 'Catatan: '.$note : '+ Tambah catatan' }}
        </button>

        <div class="flex items-center justify-between gap-3">
            {{-- Item yang tidak bisa dipesan tidak punya harga yang bisa ditampilkan. --}}
            <p class="text-body-sm-strong text-text-primary tabular-nums">{{ $price === null ? '' : \App\Support\Format::rupiah($price) }}</p>
            <x-form.stepper
                :value="$quantity"
                :max="$max"
                removable
                :label="'Jumlah '.$name"
                x-on:stepper-change="$refs.jumlah.value = $event.detail.jumlah; $refs.ubah.requestSubmit()"
                x-on:stepper-remove="$refs.hapus.requestSubmit()"
            />
        </div>

        {{-- Muncul saat tombol tambah mati karena stok. teks sendiri: tidak ada di Figma --}}
        @if (! $error && $stock !== null && $quantity >= $max)
            <p class="self-end text-caption text-text-muted">Stok tinggal {{ $stock }}</p>
        @endif

        @if ($error)
            <p role="alert" class="text-caption text-error-strong">
                {{ $error }}
                {{-- teks sendiri: tidak ada di Figma --}}
                <button type="button" class="text-caption-strong underline" x-on:click="$refs.hapus.requestSubmit()">Hapus</button>
            </p>
        @endif
    </div>

    <form x-ref="ubah" method="POST" action="{{ $updateUrl }}" hidden>
        @csrf
        @method('PATCH')
        <input type="hidden" name="jumlah" x-ref="jumlah" value="{{ $quantity }}">
    </form>
    <form x-ref="hapus" method="POST" action="{{ $destroyUrl }}" hidden>
        @csrf
        @method('DELETE')
    </form>
</article>
