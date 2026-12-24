<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Geocoding\MapPlaceSearch;
use App\Services\Map\MapSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Search box of the map page (`GET /map/search?q=`, JSON, throttled).
 *
 * Our own regions and places come back at once. `meta.addresses` then tells the browser to ask
 * again with `addresses=1` for roads and addresses, which may take the outside provider a second.
 */
class MapPlaceSearchController extends Controller
{
    public function __invoke(Request $request, MapPlaceSearch $search, MapSettings $map): JsonResponse
    {
        abort_unless($map->enabled(), 404);

        $text = $request->query('q');
        $text = is_string($text) ? $text : '';

        if ($request->boolean('addresses')) {
            return response()->json(['data' => $search->addresses($text), 'meta' => ['addresses' => false]]);
        }

        $own = $search->own($text);

        return response()->json(['data' => $own, 'meta' => ['addresses' => $search->wantsAddresses($text, $own)]]);
    }
}
