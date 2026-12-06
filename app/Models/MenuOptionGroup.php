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

    // Kolom yang boleh diisi dari form.
    protected $fillable = [
        'id_menu',
        'id_grup_pos',
        'dari_varian',
        'nama_grup',
        'wajib',
        'min_pilih',
        'maks_pilih',
    ];

    // Aturan wajib serta batas minimal dan maksimal pilihan.
    protected function casts(): array
    {
        return [
            'dari_varian' => 'boolean',
            'wajib' => 'boolean',
            'min_pilih' => 'integer',
            'maks_pilih' => 'integer',
        ];
    }

    // Pemilik tenant grup ditentukan lewat menunya.
    public static function tenantParent(): array
    {
        return [Menu::class, 'id_menu'];
    }

    // Menu pemilik grup.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Pilihan di dalam grup ini.
    public function opsi(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'id_grup', 'id_grup');
    }
}
