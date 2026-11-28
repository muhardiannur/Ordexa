<?php

namespace App\Jobs\Middleware;

use App\Support\TenantContext;
use Closure;

/**
 * Memasang tenant aktif selama job berjalan. Pemakaian di Job:
 *     public function middleware(): array { return [new UseTenant($this->idTenant)]; }
 * Job menyimpan ID (bukan objek model tenant), lalu memuat data di dalam handle().
 */
final class UseTenant
{
    public function __construct(private readonly int $idTenant) {}

    public function handle(object $job, Closure $next): void
    {
        app(TenantContext::class)->run($this->idTenant, fn () => $next($job));
    }
}
