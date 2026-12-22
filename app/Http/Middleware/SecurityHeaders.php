<?php

namespace App\Http\Middleware;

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
            $response->headers->set($header, $this->policy());
        }
    }

    /**
     * Inertia's page payload is an inert JSON script and the SEO JSON-LD is a data block, so neither
     * needs `script-src` allowances. Leaflet writes inline styles, hence `'unsafe-inline'` for styles.
     */
    private function policy(): string
    {
        $scripts = ["'self'"];
        $styles = ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'];
        $images = ["'self'", 'data:', 'blob:'];
        $connect = ["'self'"];

        if ($tileOrigin = $this->tileOrigin()) {
            $images[] = $tileOrigin;
        }

        if (app()->isLocal()) {
            // Vite dev server (HMR over http and websocket) and the React Refresh inline preamble.
            $dev = ['http://localhost:*', 'http://127.0.0.1:*', 'http://[::1]:*'];
            $scripts = [...$scripts, "'unsafe-inline'", ...$dev];
            $styles = [...$styles, ...$dev];
            $connect = [...$connect, ...$dev, 'ws://localhost:*', 'ws://127.0.0.1:*', 'ws://[::1]:*'];
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $scripts),
            'style-src '.implode(' ', $styles),
            "font-src 'self' data: https://fonts.bunny.net",
            'img-src '.implode(' ', $images),
            'connect-src '.implode(' ', $connect),
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }

    /**
     * Scheme and host of the configured map tile server, with the `{s}` subdomain placeholder widened.
     */
    private function tileOrigin(): ?string
    {
        $url = (string) config('varatiya.map.tile_url');

        if (preg_match('#^(https?://[^/]+)#i', $url, $matches) !== 1) {
            return null;
        }

        return str_replace('{s}', '*', $matches[1]);
    }
}
