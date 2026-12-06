<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** meja. nomor_meja adalah nama tampil ("Meja 13" atau nama sendiri). */
class Table extends Model
{
    use BelongsToTenant;

    protected $table = 'tables';

    protected $primaryKey = 'id_meja';

    // Nama meja dan kode QR-nya.
    protected $fillable = [
        'nomor_meja',
        'kode_qr',
    ];

    // Nama "Meja NN" berikutnya, lanjut dari nomor tertinggi; nomor kosong tidak diisi ulang.
    // Meja yang diganti nama di luar pola itu tidak ikut dihitung.
    /** @return list<string> */
    public static function namaBerikutnya(int $jumlah): array
    {
        $ada = static::query()->pluck('nomor_meja');
        $nomor = (int) $ada->map(fn (string $n): int => preg_match('/^meja\s+(\d{1,6})$/i', trim($n), $c) ? (int) $c[1] : 0)->max();
        $terpakai = $ada->map(fn (string $n): string => mb_strtolower(trim($n)))->flip();
        $hasil = [];

        while (count($hasil) < $jumlah) {
            $nama = sprintf('Meja %02d', ++$nomor);

            if (! $terpakai->has(mb_strtolower($nama))) {
                $hasil[] = $nama;
            }
        }

        return $hasil;
    }

    // Pesanan yang dibuat dari meja ini.
    public function pesanan(): HasMany
    {
        return $this->hasMany(Order::class, 'id_meja', 'id_meja');
    }
}
