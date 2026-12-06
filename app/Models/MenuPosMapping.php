<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** pemetaan_menu_pos: satu menu ↔ satu produk POS per tenant. */
class MenuPosMapping extends Model
{
    use BelongsToTenant;

    protected $table = 'menu_pos_mappings';

    protected $primaryKey = 'id_pemetaan';

    // Pasangan menu Ordexa dan produk Pawoon.
    protected $fillable = [
        'id_menu',
        'id_produk_pos',
    ];

    // Menu yang dipetakan.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    // Produk di cache Pawoon yang dipasangkan; scope tenant membatasi ke produk tenant sendiri.
    public function produk(): BelongsTo
    {
        return $this->belongsTo(PosProduct::class, 'id_produk_pos', 'id_produk_pos');
    }

    // Pemeriksaan tambahan setiap kali pemetaan disimpan.
    protected static function booted(): void
    {
        static::saving(function (self $pemetaan): void {
            // Menu harus milik tenant yang sama dengan pemetaannya.
            $tenant = $pemetaan->id_tenant ?? app(TenantContext::class)->id();
            $cocok = Menu::query()->withoutGlobalScope(TenantScope::class)
                ->whereKey($pemetaan->id_menu)->where('id_tenant', $tenant)->exists();

            if (! $cocok) {
                throw new LogicException('Menu bukan milik tenant ini.');
            }
        });
    }
}
