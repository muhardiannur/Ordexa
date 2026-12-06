{{--
    DS/12 Baris Impor Produk (modal impor T-05). Dipakai di dalam x-for Alpine dengan variabel p
    (id_produk_pos, nama, sku, kategori, harga, alasan). model: nama larik pilihan di Alpine.
    Baris yang punya alasan (sudah jadi menu, harga Rp0, nama dipakai) redup dan tidak bisa dipilih.
--}}
@props([
    'model' => 'dipilih',
])

<tr
    {{ $attributes->class('border-b border-border-default last:border-b-0') }}
    x-bind:class="{{ $model }}.includes(p.id_produk_pos) ? 'bg-primary-subtle' : 'bg-bg-surface'"
>
    {{-- Sel centang ditulis sendiri karena baris modal ini 48, lebih pendek dari sel tabel halaman. --}}
    <td class="h-12 w-12 px-4">
        <x-form.checkbox x-model="{{ $model }}" x-bind:value="p.id_produk_pos" x-bind:disabled="p.alasan !== null" x-bind:aria-label="'Pilih ' + p.nama" />
    </td>

    {{-- Nama dan kode produk Pawoon. --}}
    <td class="h-12 px-4 py-1">
        <span class="block max-w-60 truncate text-label" x-bind:class="p.alasan === null ? 'text-text-primary' : 'text-text-muted'" x-text="p.nama"></span>
        <span class="block text-caption text-text-muted" x-text="p.sku"></span>
    </td>
    <td class="px-4 text-body-sm" x-bind:class="p.alasan === null ? 'text-text-secondary' : 'text-text-muted'" x-text="p.kategori"></td>
    <td class="px-4 text-label tabular-nums" x-bind:class="p.alasan === null ? 'text-text-primary' : 'text-text-muted'" x-text="'Rp' + p.harga.toLocaleString('id-ID')"></td>

    {{-- Alasan tidak bisa dipilih; nama menu ditulis di baris kedua. --}}
    <td class="px-4">
        <span class="block text-caption text-text-secondary" x-text="(p.alasan ?? '').split(': ')[0]"></span>
        <span class="block max-w-35 truncate text-caption text-text-muted" x-text="(p.alasan ?? '').split(': ').slice(1).join(': ')"></span>
    </td>
</tr>
