{{-- C-03 Keranjang, termasuk keranjang kosong dan galat per item. --}}
@extends('layouts.customer')

@section('title', 'Keranjang')

@section('content')
    <x-customer.app-bar title="Keranjang" :back-href="$urlMenu" />

    @if ($errors->has('keranjang') || ($kendala && $items !== []))
        <div class="px-5 pt-4">
            <x-feedback.alert color="error" :title="$errors->first('keranjang') ?: $kendala" />
        </div>
    @endif

    @if ($items === [])
        {{-- teks sendiri: tidak ada di Figma --}}
        <x-feedback.empty-state class="flex-1 justify-center" icon="shopping-bag" title="Keranjang masih kosong" description="Pilih menu dulu, lalu kembali ke sini.">
            <x-slot:action>
                <x-action.button :href="$urlMenu" :size="44">Kembali ke Menu</x-action.button>
            </x-slot:action>
        </x-feedback.empty-state>
    @else
        {{-- Diperiksa berkala; bila isi keranjang berubah halaman dimuat ulang dan pelanggan diberi tahu. --}}
        <div x-data="pantau({ url: @js($urlVersi), versi: @js($versi) })" x-on:submit.window="hentikan()" x-on:pageshow.window="lanjutkan()">
            {{-- teks sendiri: tidak ada di Figma --}}
            <div x-show="diperbarui" x-cloak class="px-5 pt-4">
                <x-feedback.alert color="warning" title="Pesananmu baru saja diperbarui. Cek lagi harga dan ketersediaannya." />
            </div>
        </div>

        <div class="px-5 pt-5 pb-1">
            <x-customer.table-info :table="$namaMeja" :tenant="$tenant->nama_usaha" />
        </div>

        {{-- Daftar item; galat dari server (saat Bayar) atau dari pemeriksaan menu tampil di itemnya. --}}
        @foreach ($items as $item)
            <x-customer.cart-item
                :name="$item['nama_menu']"
                :photo="$item['foto'] ? asset('storage/'.$item['foto']) : null"
                :options="implode(' · ', array_column($item['opsi'], 'nama_opsi'))"
                :note="$item['catatan']"
                :price="$item['galat'] === null ? $item['subtotal'] : null"
                :quantity="$item['jumlah']"
                :max="$item['maks']"
                :stock="$item['stok']"
                :note-sheet="'catatan-'.$item['kunci']"
                :update-url="route('customer.cart.update', [$tenant->slug, $item['kunci']])"
                :destroy-url="route('customer.cart.destroy', [$tenant->slug, $item['kunci']])"
                :error="$item['galat'] ?? $errors->first('baris.'.$item['kunci'])"
            />
        @endforeach

        <div class="px-5 py-6">
            <x-customer.add-more :href="$urlMenu" />
        </div>

        {{-- Bottom sheet catatan per item. --}}
        <div>
            @foreach ($items as $item)
                <form method="POST" action="{{ route('customer.cart.update', [$tenant->slug, $item['kunci']]) }}">
                    @csrf
                    @method('PATCH')
                    <x-overlay.bottom-sheet :name="'catatan-'.$item['kunci']" label="Catatan untuk dapur">
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="isi-catatan-{{ $item['kunci'] }}" class="text-h4 text-text-primary">Catatan untuk dapur</label>
                                <p class="text-body-sm text-text-secondary">{{ $item['nama_menu'] }}</p>
                            </div>
                            <x-form.textarea name="catatan" :id="'isi-catatan-'.$item['kunci']" :value="$item['catatan']" :keep-old="false" />
                        </div>
                        <x-slot:footer>
                            {{-- teks sendiri: tidak ada di Figma --}}
                            <x-action.button submit-loading :size="52">Simpan Catatan</x-action.button>
                        </x-slot:footer>
                    </x-overlay.bottom-sheet>
                </form>
            @endforeach
        </div>

        <x-customer.bottom-bar variant="keranjang" :count="$ringkasan['jumlah_item']" :total="$ringkasan['total']">
            {{-- Item bermasalah harus dihapus dulu, dan toko harus menerima pesanan. --}}
            <x-action.button :href="route('customer.checkout', $tenant->slug)" :size="52" :disabled="$kendala !== null || array_filter(array_column($items, 'galat')) !== []" class="w-49 min-w-0 px-2! text-center whitespace-normal!">Lanjut ke Pembayaran</x-action.button>
        </x-customer.bottom-bar>
    @endif
@endsection
