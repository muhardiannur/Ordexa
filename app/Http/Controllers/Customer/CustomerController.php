<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\Tenant;
use App\Support\SesiPelanggan;
use Illuminate\Http\Request;

/** Dasar controller Customer: tenant dari URL, sesi per tenant, dan alamat menu meja. */
abstract class CustomerController extends Controller
{
    // Dipasang middleware "tenant" dari slug di URL.
    protected function tenant(Request $request): Tenant
    {
        return $request->attributes->get('tenant');
    }

    protected function sesi(Request $request): SesiPelanggan
    {
        return SesiPelanggan::untuk($request->session(), $this->tenant($request));
    }

    // Nama meja di sesi untuk ditampilkan di keranjang dan checkout.
    protected function namaMeja(Request $request): ?string
    {
        $meja = $this->sesi($request)->meja();

        return $meja === null ? null : Table::query()->find($meja)?->nomor_meja;
    }

    // Kode pesanan C-07 yang membuka riwayat, dibawa di URL supaya tombol kembali bisa pulang ke sana.
    /** @return array<string, string> */
    protected function asalRiwayat(Request $request): array
    {
        $kode = $request->query('asal');

        return is_string($kode) && preg_match('/^ODX-\d+$/', $kode) ? ['asal' => $kode] : [];
    }

    // C-01 untuk meja di sesi; bila mejanya hilang, ke alamat tenant (layar "pindai ulang").
    protected function alamatMenu(Request $request): string
    {
        $meja = $this->sesi($request)->meja();
        $kode = $meja === null ? null : Table::query()->find($meja)?->kode_qr;
        $slug = $this->tenant($request)->slug;

        return $kode === null ? url($slug) : route('customer.menu', [$slug, $kode]);
    }
}
