<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** produk_pos: cache produk Pawoon per tenant. */
class PosProduct extends Model
{
    use BelongsToTenant;

    protected $table = 'pos_products';

    // Salinan data produk hasil impor dari Pawoon.
    protected $fillable = [
        'id_produk_pos',
        'id_induk_pos',
        'nama',
        'deskripsi',
        'url_foto',
        'sku',
        'harga',
        'id_kategori_pos',
        'nama_kategori',
        'punya_varian',
        'punya_opsi',
        'stok_membatasi',
        'stok',
        'stok_dibaca',
        'produk_baru',
        'hilang_sejak',
        'diperbarui_pos',
        'waktu_impor',
    ];

    // Tipe harga, penanda produk, dan waktu.
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'punya_varian' => 'boolean',
            'punya_opsi' => 'boolean',
            'stok_membatasi' => 'boolean',
            'stok' => 'integer',
            'stok_dibaca' => 'datetime',
            'produk_baru' => 'boolean',
            'hilang_sejak' => 'datetime',
            'diperbarui_pos' => 'datetime',
            'waktu_impor' => 'datetime',
        ];
    }

    // Produk yang tampil di daftar; varian diwakili induknya.
    public function scopeUtama(Builder $query): void
    {
        $query->whereNull('id_induk_pos');
    }

    // Varian milik produk induk ini.
    public function varian(): HasMany
    {
        return $this->hasMany(self::class, 'id_induk_pos', 'id_produk_pos');
    }

    // Kode produk beserta jumlah variannya; muat dulu varian_count supaya angkanya tampil.
    public function kodeTampil(): ?string
    {
        $jumlah = (int) ($this->varian_count ?? 0);

        return collect([$this->sku, $jumlah > 0 ? "{$jumlah} varian" : null])->filter()->implode(' · ') ?: null;
    }

    // Produk yang masih ada di Pawoon pada pembaruan terakhir. TBD: KT-22.
    public function scopeTersedia(Builder $query): void
    {
        $query->whereNull('hilang_sejak');
    }

    // Pasangan menu produk ini, bila ada.
    public function pemetaan(): HasOne
    {
        return $this->hasOne(MenuPosMapping::class, 'id_produk_pos', 'id_produk_pos');
    }
}
