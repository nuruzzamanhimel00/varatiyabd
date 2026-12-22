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
 * middleware.
 */
class EnsureAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->status->canAccess()) {
            return redirect(Locale::path('/account/status'));
        }

        return $next($request);
    }
}
