<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Settings;
use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin-controlled maintenance mode (SRS 34.12).
 *
 * While `maintenance.enabled` is on, every web request gets a branded 503 with
 * a `Retry-After` header, except: signed-in admins (so they are never locked
 * out), the admin sign-in and sign-out endpoints (so an admin can sign in or
 * switch accounts), the health check, robots.txt, the sitemaps and static
 * assets. A signed-in non-admin gets the 503 like a guest.
 *
 * Registered in the web group and ahead of the role/approval gates in bootstrap/app.php,
 * so a blocked user never sees a 403 or a status redirect instead of the 503.
 */
class EnforceMaintenanceMode
{
    /** Seconds crawlers and clients are asked to wait before retrying. */
    public const RETRY_AFTER_SECONDS = 900;

    /**
     * Paths open to everyone, without the `en/` locale prefix.
     *
     * @var list<string>
     */
    private const OPEN_PATHS = [
        'up',
        'robots.txt',
        'sitemap.xml',
        'sitemap-*.xml',
        'admin/login',
        'logout',
        'favicon.ico',
        'favicon.svg',
        'apple-touch-icon.png',
        'build/*',
        'storage/*',
        'fonts/*',
    ];

    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isOpenPath($request) || ! $this->settings->bool('maintenance', 'enabled')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user instanceof User && $user->isAdmin()) {
            return $next($request);
        }

        return $this->unavailable($request);
    }

    private function isOpenPath(Request $request): bool
    {
        $path = trim($request->path(), '/');
        $path = (string) preg_replace('#^en(?=/|$)#', '', $path);
        $path = ltrim($path, '/');

        foreach (self::OPEN_PATHS as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    private function unavailable(Request $request): Response
    {
        $message = $this->message();

        // Runs ahead of the role and approval gates, so it applies the Inertia setup (shared props,
        // root view, asset version) itself by passing the page through the Inertia middleware.
        $response = $request->expectsJson() && ! $request->header('X-Inertia')
            ? response()->json(['message' => $message ?? __('settings.maintenance_default')])
            : app(HandleInertiaRequests::class)->handle(
                $request,
                fn (Request $request): Response => Inertia::render('errors/maintenance', ['message' => $message])->toResponse($request),
            );

        $response->setStatusCode(503);
        $response->headers->set('Retry-After', (string) self::RETRY_AFTER_SECONDS);

        return $response;
    }

    /**
     * The admin's message in the visitor's language, else in the other language, else null.
     */
    private function message(): ?string
    {
        $current = Locale::current();

        foreach ([$current, ...array_diff(Locale::supported(), [$current])] as $locale) {
            $text = $this->settings->string('maintenance', 'message_'.$locale);

            if ($text !== null && trim($text) !== '') {
                return $text;
            }
        }

        return null;
    }
}
