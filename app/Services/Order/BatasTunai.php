<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\SesiPelanggan;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * KT-124: batas pesanan bayar di kasir yang belum dibayar, per perangkat dan per meja, supaya
 * pesanan fiktif tidak menumpuk di POS. QRIS tidak dibatasi. Butuh tenant aktif.
 */
class BatasTunai
{
    // Pesan untuk pelanggan bila batasnya sudah tercapai, null bila masih boleh. Teks sendiri: tidak ada di Figma.
    public function kendala(SesiPelanggan $sesi, ?int $idMeja): ?string
    {
        $batas = config('ordexa.tunai_belum_dibayar');

        if ($this->belumDibayar()->whereKey($sesi->pesanan())->count() >= $batas['per_perangkat']) {
            return 'Bayar dulu pesananmu di kasir, atau pilih QRIS.';
        }

        if ($idMeja !== null && $this->belumDibayar()->where('id_meja', $idMeja)->count() >= $batas['per_meja']) {
            return 'Meja ini masih punya pesanan yang belum dibayar. Bayar di kasir dulu, atau pilih QRIS.';
        }

        return null;
    }

    // Periksa dan buat harus bergantian per meja.
    public function kunci(?int $idMeja, Closure $kerja): mixed
    {
        return Cache::lock('tunai-meja:'.($idMeja ?? 0), 30)->block(10, $kerja);
    }

    // Pesanan tunai lama tidak dihitung, supaya yang lupa dihapus kasir tidak mengunci meja.
    /** @return Builder<Order> */
    private function belumDibayar(): Builder
    {
        return Order::query()->where('status_pesanan', OrderStatus::MenungguPembayaranTunai)
            ->where('waktu_dibuat', '>=', now()->subHours(config('ordexa.tunai_belum_dibayar.jam')));
    }
}
