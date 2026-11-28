<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alias "role": role:owner atau role:super-admin. Dipasang sesudah "auth". */
final class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array($request->user()?->peran?->value, $roles, true), 403);

        return $next($request);
    }
}
