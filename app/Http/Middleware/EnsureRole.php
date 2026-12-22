<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Backend role gate: `role:admin` or `role:seller,admin` (any of the roles).
 * Guests and users without a matching role get a 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = $user !== null && collect($roles)
            ->map(fn (string $role): ?UserRole => UserRole::tryFrom($role))
            ->filter()
            ->contains(fn (UserRole $role): bool => $user->hasRole($role));

        abort_unless($allowed, 403);

        return $next($request);
    }
}
