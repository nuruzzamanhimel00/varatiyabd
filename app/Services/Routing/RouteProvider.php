<?php

namespace App\Services\Routing;

use App\Enums\TravelMode;

/**
 * Finds the way between points on the map.
 *
 * @phpstan-type RoutePoint array{lat: float, lng: float}
 * @phpstan-type RouteStep array{turn: string, exit: int|null, name: string, distance: float, duration: float, index: int}
 * @phpstan-type Route array{distance: float, duration: float, via: list<string>, geometry: list<array{0: float, 1: float}>, steps: list<RouteStep>, stops: list<int>}
 */
interface RouteProvider
{
    /**
     * The best route first, then alternatives when there are any. An empty list means
     * the points cannot be connected.
     *
     * `geometry` holds [longitude, latitude] pairs; a step's `index` is where in it the step
     * starts, and `stops` is where each stop and the destination lie. Metres and seconds.
     *
     * @param  non-empty-list<RoutePoint>  $points  Start, stops, destination.
     * @return list<Route>
     *
     * @throws RouteUnavailable
     */
    public function routes(array $points, TravelMode $mode): array;
}
