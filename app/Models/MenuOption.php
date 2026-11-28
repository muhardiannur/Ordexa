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

    protected $fillable = [
        'id_grup',
        'nama_opsi',
        'tambahan_harga',
    ];

    protected function casts(): array
    {
        return [
            'tambahan_harga' => 'integer',
        ];
    }

    public static function tenantParent(): array
    {
        return [Menu::class, 'id_menu'];
    }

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

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    public function grup(): BelongsTo
    {
        return $this->belongsTo(MenuOptionGroup::class, 'id_grup', 'id_grup');
    }
}
