<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * role:admin       → Administration Section or Super Admin
 * role:super_admin → Super Admin only
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $ok = match ($role) {
            'admin' => $user?->isAdmin(),
            'super_admin' => $user?->isSuperAdmin(),
            default => false,
        };
        abort_unless($ok, 403);

        return $next($request);
    }
}
