<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MapRouteRequest;
use App\Services\Map\MapSettings;
use App\Services\Routing\RouteProvider;
use App\Services\Routing\RouteUnavailable;
use Illuminate\Http\JsonResponse;

/**
 * Directions (`GET /map/route?points=&mode=`, JSON, throttled). An empty list means there is
 * no way between the points; 503 means the routing server cannot be used right now.
 */
class MapRouteController extends Controller
{
    public function __invoke(MapRouteRequest $request, RouteProvider $router, MapSettings $map): JsonResponse
    {
        abort_unless($map->directionsEnabled(), 404);

        try {
            $routes = $router->routes($request->points(), $request->mode());
        } catch (RouteUnavailable) {
            return response()->json(['message' => __('discovery.route.unavailable')], 503);
        }

        return response()->json(['data' => $routes])->header('Cache-Control', 'private, max-age=300');
    }
}
