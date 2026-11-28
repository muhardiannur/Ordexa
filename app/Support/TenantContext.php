<?php

namespace App\Support;

use App\Models\Tenant;
use Closure;

/**
 * Tenant aktif untuk global scope BelongsToTenant (docs/data-dan-status.md 1.1).
 * Di-bind "scoped": direset otomatis di tiap request dan tiap job antrean.
 * Tanpa tenant aktif, query model tenant tidak mengembalikan data apa pun.
 */
final class TenantContext
{
    private ?int $id = null;

    public function id(): ?int
    {
        return $this->id;
    }

    public function set(Tenant|int $tenant): void
    {
        $this->id = $tenant instanceof Tenant ? (int) $tenant->getKey() : $tenant;
    }

    public function forget(): void
    {
        $this->id = null;
    }

    /**
     * Jalankan callback sebagai satu tenant, lalu pulihkan konteks sebelumnya.
     * Dipakai Job, webhook, seeder, dan test.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Tenant|int $tenant, Closure $callback): mixed
    {
        $previous = $this->id;
        $this->set($tenant);

        try {
            return $callback();
        } finally {
            $this->id = $previous;
        }
    }

    /**
     * Perulangan semua tenant untuk Command terjadwal: tiap putaran punya konteksnya sendiri.
     *
     * @param  Closure(Tenant): void  $callback
     */
    public function forEachTenant(Closure $callback): void
    {
        foreach (Tenant::query()->lazyById() as $tenant) {
            $this->run($tenant, fn () => $callback($tenant));
        }
    }
}
