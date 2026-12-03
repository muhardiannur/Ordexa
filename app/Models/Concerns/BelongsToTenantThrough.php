<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Model anak tanpa kolom id_tenant: isolasi mengikuti induknya (menu atau pesanan).
 * Model memakai method statis tenantParent(): [kelas induk, kolom foreign key].
 */
trait BelongsToTenantThrough
{
    /** @return array{0: class-string<Model>, 1: string} */
    abstract public static function tenantParent(): array;

    // Otomatis jalan saat model dipakai: memasang filter dan penjaga tenant.
    public static function bootBelongsToTenantThrough(): void
    {
        // Baca hanya data yang induknya milik tenant aktif.
        static::addGlobalScope('tenant', function (Builder $query): void {
            [$parent, $foreignKey] = static::tenantParent();

            // Query induk memakai scope tenantnya sendiri, jadi tanpa konteks hasilnya kosong.
            $query->whereIn(
                $query->getModel()->qualifyColumn($foreignKey),
                $parent::query()->select((new $parent)->getQualifiedKeyName()),
            );
        });

        // Tolak simpan atau hapus bila induknya milik tenant lain.
        $guard = function (Model $model): void {
            [$parent, $foreignKey] = static::tenantParent();

            if (app(TenantContext::class)->id() === null) {
                return;
            }

            foreach (array_filter([$model->getAttribute($foreignKey), $model->getOriginal($foreignKey)]) as $parentKey) {
                if (! $parent::query()->whereKey($parentKey)->exists()) {
                    throw new LogicException(class_basename($model).' merujuk data tenant lain.');
                }
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }
}
