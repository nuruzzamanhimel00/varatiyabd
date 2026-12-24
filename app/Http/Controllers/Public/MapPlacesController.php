<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MapPlacesRequest;
use App\Models\Place;
use App\Services\Map\MapSettings;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;

/**
 * Our own verified places inside the visible map (`GET /map/places?bounds=&categories=`, JSON,
 * throttled). The browser adds the ones OpenStreetMap knows from the map tiles.
 */
class MapPlacesController extends Controller
{
    public const LIMIT = 200;

    public function __invoke(MapPlacesRequest $request, MapSettings $map): JsonResponse
    {
        abort_unless($map->enabled() && $map->showsPlaces(), 404);

        [$south, $west, $north, $east] = $request->bounds();

        $places = Place::query()
            ->publiclyVisible()
            ->withinBounds($south, $north, $west, $east)
            ->whereIn('category', $request->categories())
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get(['id', 'name_bn', 'name_en', 'category', 'latitude', 'longitude']);

        return response()->json(['data' => $places->map(static fn (Place $place): array => [
            'id' => $place->id,
            'name' => $place->displayName(Locale::current()),
            'category' => $place->category->value,
            'lat' => $place->latitude,
            'lng' => $place->longitude,
        ])->all()]);
    }
}
