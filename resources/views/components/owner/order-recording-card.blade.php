{{-- DS/12 Kartu Pencatatan Pesanan (T-04): outlet dan metode di Pawoon, hanya dibaca. Tombol lewat slot "action". --}}
@props([
    'outlet' => null,
    'salesType' => null,
    'paymentMethod' => null,
])

<section {{ $attributes->class('flex w-full flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-card-padding') }}>
    <h2 class="text-h4 text-text-primary">Pencatatan pesanan di Pawoon</h2>

    {{-- Tiga pilihan yang disimpan saat menghubungkan. --}}
    <div class="flex flex-col divide-y divide-border-default">
        <x-data.info-row label="Outlet tujuan" :value="$outlet ?? '-'" class="py-4 first:pt-1" />
        <x-data.info-row label="Tipe penjualan" :value="$salesType ?? '-'" class="py-4" />
        <x-data.info-row label="Metode bayar untuk QRIS" :value="$paymentMethod ?? '-'" class="py-4 last:pb-1" />
    </div>

    @isset($action)
        <div class="flex justify-end">{{ $action }}</div>
    @endisset
</section>
