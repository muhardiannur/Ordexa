<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Contracts\Session\Session;

/**
 * Satu-satunya tempat kunci sesi Customer (C-01 s.d. C-12), dipisah per tenant supaya keranjang
 * dan pesanan satu usaha tidak terbawa ke usaha lain.
 */
final class SesiPelanggan
{
    private function __construct(private readonly Session $sesi, private readonly string $awalan) {}

    public static function untuk(Session $sesi, Tenant $tenant): self
    {
        return new self($sesi, 'pelanggan.'.$tenant->getKey().'.');
    }

    // Meja dari QR terakhir yang dipindai.
    public function meja(): ?int
    {
        return $this->sesi->get($this->awalan.'meja');
    }

    public function pilihMeja(int $idMeja): void
    {
        $this->sesi->put($this->awalan.'meja', $idMeja);
    }

    // Baris keranjang mentah; harganya selalu dihitung ulang dari database.
    /** @return array<string, array<string, mixed>> */
    public function keranjang(): array
    {
        return $this->sesi->get($this->awalan.'keranjang', []);
    }

    /** @param  array<string, array<string, mixed>>  $baris */
    public function simpanKeranjang(array $baris): void
    {
        $this->sesi->put($this->awalan.'keranjang', $baris);
    }

    // Pesanan yang dibuat dari perangkat ini.
    /** @return list<int> */
    public function pesanan(): array
    {
        return $this->sesi->get($this->awalan.'pesanan', []);
    }

    // Email checkout hanya untuk mengisi form berikutnya, BUKAN bukti kepemilikan email.
    public function catatPesanan(int $idPesanan, string $email): void
    {
        $this->sesi->put($this->awalan.'pesanan', [...$this->pesanan(), $idPesanan]);
        $this->sesi->put($this->awalan.'email', $email);
    }

    public function email(): ?string
    {
        return $this->sesi->get($this->awalan.'email');
    }

    // Dipanggil hanya setelah tautan C-12 terbukti sah.
    public function bukaRiwayat(string $email): void
    {
        $this->sesi->put($this->awalan.'riwayat_email', $email);
    }

    // Email yang sudah dibuktikan lewat tautan C-12.
    public function emailRiwayat(): ?string
    {
        return $this->sesi->get($this->awalan.'riwayat_email');
    }
}
