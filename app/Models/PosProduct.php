<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** produk_pos: cache produk Pawoon per tenant. */
class PosProduct extends Model
{
    use BelongsToTenant;

    protected $table = 'pos_products';

    // Salinan data produk hasil impor dari Pawoon.
    protected $fillable = [
        'id_produk_pos',
        'nama',
        'sku',
        'harga',
        'id_kategori_pos',
        'nama_kategori',
        'punya_varian',
        'produk_baru',
        'diperbarui_pos',
        'waktu_impor',
    ];

    // Tipe harga, penanda produk, dan waktu.
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'punya_varian' => 'boolean',
            'produk_baru' => 'boolean',
            'diperbarui_pos' => 'datetime',
            'waktu_impor' => 'datetime',
        ];
    }
}
