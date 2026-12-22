<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Records a public page view of a listing.
 *
 * One view per session and listing per 30 minutes; the owner, admins, bots
 * and prefetch requests are never counted. A failure here must never break
 * the page, so every error is reported and swallowed.
 */
final class PropertyViewRecorder
{
    public const WINDOW_MINUTES = 30;

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|monitor|uptime|pingdom|lighthouse|curl|wget|python|httpclient|go-http|java\//i';

    /**
     * Record the view when it counts. Returns whether a row was written.
     */
    public function record(Request $request, Property $property): bool
    {
        try {
            if (! $this->shouldCount($request, $property)) {
                return false;
            }

            $key = "discovery.viewed.{$property->id}";
            $session = $request->session();
            $lastViewed = $session->get($key);

            if (is_int($lastViewed) && $lastViewed > now()->subMinutes(self::WINDOW_MINUTES)->getTimestamp()) {
                return false;
            }

            $visitorKey = "discovery.viewed.{$property->id}.{$this->visitorHash($request)}";

            // Cookie-less scripts get a fresh session per request, so also dedupe on the visitor hash.
            if (! Cache::add($visitorKey, true, now()->addMinutes(self::WINDOW_MINUTES))) {
                return false;
            }

            $session->put($key, now()->getTimestamp());

            DB::transaction(function () use ($request, $property): void {
                PropertyView::query()->create([
                    'property_id' => $property->id,
                    'user_id' => $request->user()?->id,
                    'visitor_hash' => $this->visitorHash($request),
                    'viewed_at' => now(),
                ]);

                // Query builder (not Eloquent) so a view never touches updated_at.
                DB::table('properties')->where('id', $property->id)->increment('views_count');
            });

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private function shouldCount(Request $request, Property $property): bool
    {
        if (! $request->isMethod('GET') || ! $request->hasSession()) {
            return false;
        }

        if ($request->headers->has('X-Inertia-Partial-Data') || in_array($request->header('Purpose'), ['prefetch', 'preview'], true) || $request->headers->has('X-Moz')) {
            return false;
        }

        $userAgent = (string) $request->userAgent();

        if ($userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1) {
            return false;
        }

        $user = $request->user();

        return ! ($user instanceof User && ($user->id === $property->user_id || $user->isAdmin()));
    }

    /**
     * A keyed hash of IP and user agent; the raw IP is never stored.
     */
    private function visitorHash(Request $request): string
    {
        return hash_hmac('sha256', ($request->ip() ?? '').'|'.$request->userAgent(), (string) config('app.key'));
    }
}
