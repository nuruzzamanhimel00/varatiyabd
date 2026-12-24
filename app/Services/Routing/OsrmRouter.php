<?php

namespace App\Services\Routing;

use App\Enums\TravelMode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Routes from an OSRM server (OpenStreetMap data).
 *
 * Browsers never talk to OSRM: only the coordinates are sent, from this server. Answers are
 * cached for a few minutes under a hash, without anything about the visitor. After a failure
 * OSRM is left alone for half a minute, so a server that is down does not slow everybody down.
 *
 * @phpstan-import-type RoutePoint from RouteProvider
 * @phpstan-import-type RouteStep from RouteProvider
 * @phpstan-import-type Route from RouteProvider
 */
final class OsrmRouter implements RouteProvider
{
    private const PAUSE_KEY = 'varatiya:routing:paused';

    private const PAUSE_SECONDS = 30;

    private const LIMIT_KEY = 'varatiya:routing:requests';

    /** OSRM's name for "these points cannot be connected". */
    private const NOT_CONNECTED = ['NoRoute', 'NoSegment'];

    private const TURNS = [
        'uturn' => 'uturn',
        'sharp right' => 'sharp_right',
        'right' => 'right',
        'slight right' => 'slight_right',
        'slight left' => 'slight_left',
        'left' => 'left',
        'sharp left' => 'sharp_left',
    ];

    public function routes(array $points, TravelMode $mode): array
    {
        $coordinates = implode(';', array_map(
            static fn (array $point): string => sprintf('%.5F,%.5F', $point['lng'], $point['lat']),
            $points,
        ));
        $key = 'varatiya:routing:'.$mode->value.':'.hash('xxh128', $coordinates);
        $cached = Cache::get($key);

        if (is_array($cached)) {
            /** @var list<Route> $cached */
            return $cached;
        }

        if (Cache::has(self::PAUSE_KEY)) {
            throw new RouteUnavailable('The routing server failed a moment ago.');
        }

        if (! RateLimiter::attempt(self::LIMIT_KEY, max(1, (int) config('varatiya.routing.max_per_minute', 60)), static fn (): bool => true)) {
            throw new RouteUnavailable('Too many routing requests from this site.');
        }

        $routes = [];

        foreach ($this->fetch($coordinates, $mode, count($points) === 2) as $answer) {
            $route = $this->route($answer);

            if ($route !== null) {
                $routes[] = $route;
            }
        }

        Cache::put($key, $routes, now()->addMinutes((int) config('varatiya.routing.cache_minutes', 10)));

        return $routes;
    }

    /**
     * @return array<mixed>
     */
    private function fetch(string $coordinates, TravelMode $mode, bool $alternatives): array
    {
        $url = str_replace('{profile}', $mode->osrmProfile(), rtrim((string) config('varatiya.routing.url'), '/'));

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout((int) config('varatiya.routing.timeout', 8))
                ->get($url.'/'.$coordinates, [
                    // The line is put together from the steps, so a step knows its place on it.
                    'overview' => 'false',
                    'steps' => 'true',
                    'geometries' => 'geojson',
                    // OSRM only knows alternatives for a trip without stops.
                    'alternatives' => $alternatives ? '2' : 'false',
                ]);
        } catch (ConnectionException) {
            throw $this->failure('could not be reached');
        }

        if (in_array($response->json('code'), self::NOT_CONNECTED, true)) {
            return [];
        }

        $routes = $response->successful() ? $response->json('routes') : null;

        if (! is_array($routes)) {
            throw $this->failure('gave an unusable answer', $response->status());
        }

        return $routes;
    }

    private function failure(string $what, ?int $status = null): RouteUnavailable
    {
        Cache::put(self::PAUSE_KEY, true, self::PAUSE_SECONDS);
        // Never the coordinates: they may be where somebody is.
        Log::warning('Routing server '.$what.'.', ['status' => $status]);

        return new RouteUnavailable('The routing server '.$what.'.');
    }

    /**
     * @return Route|null
     */
    private function route(mixed $answer): ?array
    {
        $geometry = [];
        $steps = [];
        $stops = [];
        $legs = data_get($answer, 'legs');

        foreach (is_array($legs) ? $legs : [] as $leg) {
            foreach ((array) data_get($leg, 'steps', []) as $step) {
                $index = $this->extend($geometry, data_get($step, 'geometry.coordinates'));
                $steps = $this->withStep($steps, $step, $index);
            }

            $stops[] = max(0, count($geometry) - 1);
        }

        if (count($geometry) < 2 || $steps === []) {
            return null;
        }

        return [
            'distance' => round((float) data_get($answer, 'distance', 0), 1),
            'duration' => round((float) data_get($answer, 'duration', 0), 1),
            'via' => $this->via($steps),
            'geometry' => $geometry,
            'steps' => $steps,
            'stops' => $stops,
        ];
    }

    /**
     * Append a step's line and return the position where it starts.
     *
     * @param  list<array{0: float, 1: float}>  $geometry
     */
    private function extend(array &$geometry, mixed $coordinates): int
    {
        $start = null;

        foreach (is_array($coordinates) ? $coordinates : [] as $pair) {
            $point = [round((float) data_get($pair, 0), 6), round((float) data_get($pair, 1), 6)];

            if ($geometry === [] || $geometry[count($geometry) - 1] !== $point) {
                $geometry[] = $point;
            }

            $start ??= count($geometry) - 1;
        }

        return $start ?? max(0, count($geometry) - 1);
    }

    /**
     * Add a step, unless the traveller has nothing to do there: then it lengthens the previous one.
     *
     * @param  list<RouteStep>  $steps
     * @return list<RouteStep>
     */
    private function withStep(array $steps, mixed $step, int $index): array
    {
        $type = (string) data_get($step, 'maneuver.type');
        $modifier = (string) data_get($step, 'maneuver.modifier');
        $exit = data_get($step, 'maneuver.exit');
        $name = trim((string) (data_get($step, 'name') ?: data_get($step, 'ref')));
        $turn = match (true) {
            $type === 'depart' => 'depart',
            $type === 'arrive' => 'arrive',
            in_array($type, ['roundabout', 'rotary', 'roundabout turn'], true) => 'roundabout',
            default => self::TURNS[$modifier] ?? 'straight',
        };
        $previous = $steps === [] ? null : $steps[count($steps) - 1];
        $silent = in_array($type, ['exit roundabout', 'exit rotary', 'notification'], true)
            || ($turn === 'straight' && $previous !== null && ($name === '' || $name === $previous['name']));
        $distance = round((float) data_get($step, 'distance', 0), 1);
        $duration = round((float) data_get($step, 'duration', 0), 1);

        if ($silent && $previous !== null) {
            $previous['distance'] = round($previous['distance'] + $distance, 1);
            $previous['duration'] = round($previous['duration'] + $duration, 1);

            if ($previous['name'] === '') {
                $previous['name'] = mb_substr($name, 0, 120);
            }

            $steps[count($steps) - 1] = $previous;

            return $steps;
        }

        $steps[] = [
            'turn' => $turn,
            'exit' => $turn === 'roundabout' && is_numeric($exit) ? (int) $exit : null,
            'name' => mb_substr($name, 0, 120),
            'distance' => $distance,
            'duration' => $duration,
            'index' => $index,
        ];

        return $steps;
    }

    /**
     * The one or two roads most of the trip follows, in travel order: "via ...".
     *
     * @param  list<RouteStep>  $steps
     * @return list<string>
     */
    private function via(array $steps): array
    {
        $lengths = [];

        foreach ($steps as $step) {
            if ($step['name'] !== '') {
                $lengths[$step['name']] = ($lengths[$step['name']] ?? 0) + $step['distance'];
            }
        }

        $order = array_keys($lengths);
        arsort($lengths);
        $longest = array_slice(array_keys($lengths), 0, 2);

        return array_values(array_map(strval(...), array_filter($order, static fn (string|int $name): bool => in_array($name, $longest, true))));
    }
}
