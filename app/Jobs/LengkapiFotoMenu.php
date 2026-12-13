<?php

namespace App\Jobs;

use App\Jobs\Middleware\UseTenant;
use App\Services\Menu\PelengkapMenu;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Teruskan unduhan foto menu dari Pawoon yang tidak selesai dalam satu permintaan (MNU-7).
 * Hanya mengisi menu yang fotonya masih kosong.
 */
class LengkapiFotoMenu implements ShouldQueue
{
    use Queueable;

    // Foto yang gagal diunduh menyusul lewat Perbarui Produk, jadi job tidak diulang.
    public int $tries = 1;

    public int $timeout = 300;

    /** @param  list<int>  $idMenu */
    public function __construct(public readonly int $idTenant, public readonly array $idMenu) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new UseTenant($this->idTenant)];
    }

    public function handle(PelengkapMenu $pelengkap): void
    {
        $pelengkap->lengkapiFoto($this->idMenu);
    }
}
