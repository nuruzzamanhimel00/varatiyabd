<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Re-checks the account status on every request (never trust the session).
 *
 * Guests pass through untouched (pair with `auth`). Any non-approved account
 * is sent to the status screen at `/account/status`, which must NOT use this
 * middleware. That screen signs blocked accounts out. JSON callers get a 403.
 */
class EnsureAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->status->canAccess()) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => 'Account not approved.'], 403);
            }

            return redirect(Locale::path('/account/status'));
        }

        // One roles query shared with the role gate and the Inertia shared props.
        $user->loadMissing('roles');

        return $next($request);
    }
}
