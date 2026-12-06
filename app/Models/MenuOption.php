<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenantThrough;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** opsi_menu. id_menu selalu sama dengan menu milik grupnya. */
class MenuOption extends Model
{
    use BelongsToTenantThrough;

    protected $table = 'menu_options';

    protected $primaryKey = 'id_opsi';

    // Kolom yang boleh diisi dari form.
    protected $fillable = [
        'id_grup',
        'id_opsi_pos',
        'id_produk_pos',
        'nama_opsi',
        'tambahan_harga',
    ];

    // Tambahan harga dibaca sebagai angka.
    protected function casts(): array
    {
        return [
            'tambahan_harga' => 'integer',
        ];
    }

    // Pemilik tenant opsi ditentukan lewat menunya.
    public static function tenantParent(): array
    {
        return [Menu::class, 'id_menu'];
    }

    // Isi id_menu otomatis dari grupnya saat disimpan.
    protected static function booted(): void
    {
        // Grup dicari dengan scope tenant bila konteks aktif, jadi grup tenant lain tidak ditemukan.
        static::saving(function (self $opsi): void {
            $query = app(TenantContext::class)->id() === null
                ? MenuOptionGroup::query()->withoutGlobalScope('tenant')
                : MenuOptionGroup::query();

            $opsi->id_menu = $query->findOrFail($opsi->id_grup)->id_menu;
        });
    }

    // Menu pemilik opsi.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Produk varian Pawoon yang diwakili pilihan ini, bila berasal dari varian.
    public function produkVarian(): BelongsTo
    {
        return $this->belongsTo(PosProduct::class, 'id_produk_pos', 'id_produk_pos');
    }

    // Pilihan asal varian yang produknya sudah tidak ada di Pawoon.
    public function variannyaHilang(): bool
    {
        return $this->id_produk_pos !== null && ($this->produkVarian === null || $this->produkVarian->hilang_sejak !== null);
    }

    // Kelompok tempat opsi ini berada.
    public function grup(): BelongsTo
    {
        return $this->belongsTo(MenuOptionGroup::class, 'id_grup', 'id_grup');
    }
}
