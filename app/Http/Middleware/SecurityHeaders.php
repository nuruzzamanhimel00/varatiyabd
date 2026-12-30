<?php

namespace App\Http\Middleware;

use App\Services\Ads;
use App\Services\Map\MapSettings;
use App\Support\YouTube;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline response hardening plus a Content-Security-Policy that is report-only by default.
 * Switch it with CSP_MODE (off | report-only | enforce); see docs/security-notes.md.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Reset-password URLs carry a token and an email: never leak them to third-party hosts.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), payment=(), geolocation=(self)');

        $this->applyContentSecurityPolicy($response);

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function applyContentSecurityPolicy(Response $response): void
    {
        $header = match (config('varatiya.csp_mode')) {
            'enforce' => 'Content-Security-Policy',
            'report-only' => 'Content-Security-Policy-Report-Only',
            default => null,
        };

        if ($header !== null) {
            $response->headers->set($header, $this->policy($this->isHtml($response)));
        }
    }

    /**
     * Inertia's page payload is an inert JSON script and the SEO JSON-LD is a data block, so neither
     * needs `script-src` allowances. Leaflet writes inline styles, hence `'unsafe-inline'` for styles.
     * HTML documents may frame the YouTube player of the story section.
     * While AdSense is active, HTML documents additionally allow the Google ad hosts.
     */
    private function policy(bool $document): string
    {
        $scripts = ["'self'"];
        $styles = ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'];
        $images = ["'self'", 'data:', 'blob:'];
        $connect = ["'self'"];

        $workers = ["'self'", 'blob:'];

        // Leaflet loads tiles as images; MapLibre fetches tiles, styles, fonts and icons, and decodes them in a worker.
        $tileProviders = MapSettings::providerOrigins();
        $images = [...$images, ...$tileProviders];
        $connect = [...$connect, ...$tileProviders];

        if (app()->isLocal()) {
            // Vite dev server (HMR over http and websocket) and the React Refresh inline preamble.
            $dev = ['http://localhost:*', 'http://127.0.0.1:*'];
            $scripts = [...$scripts, "'unsafe-inline'", ...$dev];
            $styles = [...$styles, ...$dev];
            $workers = [...$workers, ...$dev];
            $connect = [...$connect, ...$dev, 'ws://localhost:*', 'ws://127.0.0.1:*'];
        }

        $frames = $document ? ["'self'", YouTube::PLAYER_ORIGIN] : null;

        $ads = app(Ads::class);

        if ($document && $ads->isActive()) {
            $sources = $ads->contentSecurityPolicySources();
            $scripts = [...$scripts, ...$sources['script']];
            $images = [...$images, ...$sources['img']];
            $connect = [...$connect, ...$sources['connect']];
            $frames = [...$frames, ...$sources['frame']];
        }

        return implode('; ', array_filter([
            "default-src 'self'",
            'script-src '.implode(' ', $scripts),
            'style-src '.implode(' ', $styles),
            "font-src 'self' data: https://fonts.bunny.net",
            'img-src '.implode(' ', $images),
            // The story film is kept as a blob where the server cannot send parts of a file.
            "media-src 'self' blob:",
            'connect-src '.implode(' ', $connect),
            'worker-src '.implode(' ', $workers),
            $frames === null ? null : 'frame-src '.implode(' ', $frames),
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
    }

    /**
     * Ad hosts only matter to HTML documents, so crawler files (sitemap, robots.txt) and JSON
     * never trigger a settings lookup.
     */
    private function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('Content-Type'), 'text/html');
    }
}
