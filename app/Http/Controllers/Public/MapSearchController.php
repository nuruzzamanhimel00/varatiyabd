<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MapSearchRequest;
use App\Http\Requests\Public\PropertySearchRequest;
use App\Http\Resources\Public\MapMarkerResource;
use App\Http\Resources\Public\PageSeo;
use App\Models\Place;
use App\Services\Places\PlacePresenter;
use App\Services\PropertySearch;
use App\Services\Search\FilterOptions;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class MapSearchController extends Controller
{
    /**
     * The map search page (`GET /map-search`). Results load from {@see self::data()}.
     */
    public function show(PropertySearchRequest $request, FilterOptions $options, PlacePresenter $places): Response
    {
        $filters = $request->filters();
        $place = $this->landmark($request);

        // A shared "near <landmark>" link carries only the landmark id: centre on it.
        if ($place !== null && ! $filters->hasCenter()) {
            $filters = $filters->with([
                'lat' => $place->latitude,
                'lng' => $place->longitude,
                'radius' => config('varatiya.search.default_radius'),
                'sort' => 'nearest',
            ]);
        }

        return Inertia::render('public/map-search', [
            'filters' => $filters->toArray(),
            'selected' => $options->selected($filters),
            'options' => $options->lists(),
            'markerLimit' => PropertySearch::MAP_LIMIT,
            'place' => $place === null ? null : $places->suggestion($place),
            'seo' => PageSeo::make(
                title: PageSeo::title(__('discovery.seo.map.title')),
                description: __('discovery.seo.map.description'),
                routeName: 'map-search',
                noindex: $filters->isFiltered(),
            ),
        ]);
    }

    /**
     * The verified, public landmark named by `?place=<id>`, if any.
     */
    private function landmark(PropertySearchRequest $request): ?Place
    {
        $id = $request->query('place');

        return is_string($id) && ctype_digit($id) && strlen($id) < 10
            ? Place::query()->publiclyVisible()->with(['area:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'district:id,name_bn,name_en'])->find((int) $id)
            : null;
    }

    /**
     * Matching listings as map markers (`GET /map-search/data`, JSON, throttled).
     * At most {@see PropertySearch::MAP_LIMIT} markers; `meta.truncated` says more exist.
     */
    public function data(MapSearchRequest $request, PropertySearch $search): JsonResponse
    {
        $filters = $request->filters();
        $results = $search->mapResults($filters);

        return response()->json([
            'data' => MapMarkerResource::list($request, $results['items']),
            'meta' => [
                'total' => $results['total'],
                'shown' => $results['items']->count(),
                'limit' => PropertySearch::MAP_LIMIT,
                'truncated' => $results['total'] > PropertySearch::MAP_LIMIT,
                'center' => $filters->hasCenter() ? ['lat' => $filters->lat, 'lng' => $filters->lng] : null,
                'radius_km' => $filters->radius,
            ],
        ]);
    }
}
