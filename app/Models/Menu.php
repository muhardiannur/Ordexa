<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** menu. Kategori disimpan sebagai atribut (tanpa tabel kategori). */
class Menu extends Model
{
    use BelongsToTenant;

    protected $table = 'menus';

    protected $primaryKey = 'id_menu';

    // Kolom yang boleh diisi dari form.
    protected $fillable = [
        'nama_menu',
        'deskripsi',
        'kategori',
        'harga',
        'foto',
        'tersedia',
    ];

    // Harga dibaca sebagai angka dan status tersedia sebagai ya atau tidak.
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'tersedia' => 'boolean',
        ];
    }

    // Kelompok pilihan, misalnya Ukuran atau Topping.
    public function grupOpsi(): HasMany
    {
        return $this->hasMany(MenuOptionGroup::class, 'id_menu', 'id_menu');
    }

    // Semua pilihan milik menu ini, lintas kelompok.
    public function opsi(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'id_menu', 'id_menu');
    }

    // Produk Pawoon yang dipasangkan dengan menu ini.
    public function pemetaan(): HasOne
    {
        return $this->hasOne(MenuPosMapping::class, 'id_menu', 'id_menu');
    }
}
