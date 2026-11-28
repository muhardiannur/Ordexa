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

    protected $fillable = [
        'nama_menu',
        'deskripsi',
        'kategori',
        'harga',
        'foto',
        'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'tersedia' => 'boolean',
        ];
    }

    public function grupOpsi(): HasMany
    {
        return $this->hasMany(MenuOptionGroup::class, 'id_menu', 'id_menu');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'id_menu', 'id_menu');
    }

    public function pemetaan(): HasOne
    {
        return $this->hasOne(MenuPosMapping::class, 'id_menu', 'id_menu');
    }
}
