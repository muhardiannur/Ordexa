<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Hanya data tenant aktif. Tanpa tenant aktif: tidak ada baris (gagal tertutup). */
final class TenantScope implements Scope
{
    // Ditambahkan otomatis ke setiap query model bertenant.
    public function apply(Builder $builder, Model $model): void
    {
        $id = app(TenantContext::class)->id();

        if ($id === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('id_tenant'), $id);
    }
}
