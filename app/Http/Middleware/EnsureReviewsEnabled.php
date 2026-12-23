<?php

namespace App\Http\Middleware;

use App\Services\Reviews\Reviews;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the review module is switched off (settings group `reviews`) none of
 * its public routes exists: a plain 404, exactly like an unknown URL.
 */
class EnsureReviewsEnabled
{
    public function __construct(private readonly Reviews $reviews) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->reviews->enabled(), 404);

        return $next($request);
    }
}
