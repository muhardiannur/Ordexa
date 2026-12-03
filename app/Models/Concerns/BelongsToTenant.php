<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Model dengan kolom id_tenant. Baca: hanya milik tenant aktif (kosong bila tidak ada).
 * Tulis: id_tenant diisi otomatis; menulis ke tenant lain ditolak.
 * Query lintas tenant (Super Admin, Command) harus eksplisit: withoutGlobalScope(TenantScope::class).
 */
trait BelongsToTenant
{
    // Otomatis jalan saat model dipakai: memasang filter dan penjaga tenant.
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        // Data baru otomatis diberi tenant aktif.
        static::creating(function (Model $model): void {
            $model->id_tenant ??= app(TenantContext::class)->id();

            if ($model->id_tenant === null) {
                throw new LogicException(class_basename($model).' dibuat tanpa tenant.');
            }
        });

        // save() dan delete() pada objek tidak melewati global scope, jadi diperiksa di sini.
        $guard = function (Model $model): void {
            $active = app(TenantContext::class)->id();
            $owners = array_filter([$model->id_tenant, $model->getOriginal('id_tenant')], fn ($id) => $id !== null);

            if ($model->exists && $model->isDirty('id_tenant')) {
                throw new LogicException('id_tenant tidak boleh dipindahkan.');
            }

            foreach ($owners as $owner) {
                if ($active !== null && (int) $owner !== $active) {
                    throw new LogicException(class_basename($model).' milik tenant lain.');
                }
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }

    // Tenant pemilik data.
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'id_tenant', 'id_tenant');
    }
}
