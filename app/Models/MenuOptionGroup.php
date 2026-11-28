<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenantThrough;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** grup_opsi_menu: mis. Ukuran (wajib, pilih 1). */
class MenuOptionGroup extends Model
{
    use BelongsToTenantThrough;

    protected $table = 'menu_option_groups';

    protected $primaryKey = 'id_grup';

    protected $fillable = [
        'id_menu',
        'nama_grup',
        'wajib',
        'min_pilih',
        'maks_pilih',
    ];

    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
            'min_pilih' => 'integer',
            'maks_pilih' => 'integer',
        ];
    }

    public static function tenantParent(): array
    {
        return [Menu::class, 'id_menu'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'id_grup', 'id_grup');
    }
}
