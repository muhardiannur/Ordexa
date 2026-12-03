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

    // Pesanan yang dibuat dari meja ini.
    public function pesanan(): HasMany
    {
        return $this->hasMany(Order::class, 'id_meja', 'id_meja');
    }
}
