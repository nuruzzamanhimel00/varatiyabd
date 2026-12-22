<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the request locale.
 *
 * Safe requests (GET/HEAD): the first URL segment decides (`/en/...` is English,
 * everything else Bangla), so crawlers always get one language per URL.
 * Unsafe requests (forms posted to the unprefixed URL): the locale last seen
 * in the session wins, so redirects stay in the user's language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->isMethodSafe()
            ? $this->fromPath($request)
            : $this->fromSession($request);

        if ($request->isMethodSafe() && $request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        app()->setLocale($locale);
        $request->setLocale($locale);

        return $next($request);
    }

    private function fromPath(Request $request): string
    {
        $first = $request->segment(1);

        return in_array($first, config('varatiya.locale_prefixes'), true) && Locale::isSupported($first)
            ? $first
            : Locale::default();
    }

    private function fromSession(Request $request): string
    {
        $stored = $request->hasSession() ? $request->session()->get('locale') : null;

        return Locale::isSupported($stored) ? $stored : Locale::default();
    }
}
