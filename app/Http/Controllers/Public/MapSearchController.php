<?php

namespace App\Http\Controllers\Public;

use App\Enums\TravelMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\MapSearchRequest;
use App\Http\Requests\Public\PropertySearchRequest;
use App\Http\Resources\Public\MapMarkerResource;
use App\Http\Resources\Public\PageSeo;
use App\Models\Place;
use App\Services\Map\MapSettings;
use App\Services\Places\PlacePresenter;
use App\Services\PropertySearch;
use App\Services\Search\FilterOptions;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MapSearchController extends Controller
{
    /**
     * The map search page (`GET /map-search`). Results load from {@see self::data()}.
     * While an admin has the map switched off, shared links open the same search as a list.
     */
    public function show(PropertySearchRequest $request, FilterOptions $options, PlacePresenter $places, PropertySearch $search, MapSettings $map): Response|RedirectResponse
    {
        if (! $map->enabled()) {
            return redirect()->to(Locale::route('properties.index', $request->query()));
        }

        $filters = $request->filters();
        $place = $this->landmark($request);
        $directions = $map->directionsEnabled() ? $this->directions($request, $search) : null;

        // A shared "near <landmark>" link carries only the landmark id: centre on it.
        if ($place !== null && ! $filters->hasCenter()) {
            $filters = $filters->with([
                'lat' => $place->latitude,
                'lng' => $place->longitude,
                'radius' => $map->defaultRadius(),
                'sort' => 'nearest',
            ]);
        }

        return Inertia::render('public/map-search', [
            'filters' => $filters->toArray(),
            'selected' => $options->selected($filters),
            'options' => $options->lists(),
            'map' => $map->forMapPage(),
            'place' => $place === null ? null : $places->suggestion($place),
            'directions' => $directions,
            'seo' => PageSeo::make(
                title: PageSeo::title(__('discovery.seo.map.title')),
                description: __('discovery.seo.map.description'),
                routeName: 'map-search',
                noindex: $filters->isFiltered() || $directions !== null,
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
     * Where a directions link leads: `?to=<listing id>`, or `?to=<lat>,<lng>&to_name=<name>` for any
     * other point, with an optional `mode`. The starting point is never part of a link.
     *
     * @return array{name: string|null, lat: float, lng: float, propertyId: int|null, mode: string|null}|null
     */
    private function directions(Request $request, PropertySearch $search): ?array
    {
        $to = $request->query('to');
        $name = $request->query('to_name');
        $mode = $request->query('mode');
        $mode = is_string($mode) ? TravelMode::tryFrom($mode)?->value : null;

        if (! is_string($to)) {
            return null;
        }

        if (ctype_digit($to) && strlen($to) <= 18) {
            $property = $search->card((int) $to);

            return $property?->latitude === null || $property->longitude === null ? null : [
                'name' => $property->title,
                'lat' => $property->latitude,
                'lng' => $property->longitude,
                'propertyId' => $property->id,
                'mode' => $mode,
            ];
        }

        if (preg_match('/^(\d{2}(?:\.\d{1,8})?),(\d{2}(?:\.\d{1,8})?)$/D', $to, $point) !== 1) {
            return null;
        }

        return [
            'name' => is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 80) : null,
            'lat' => (float) $point[1],
            'lng' => (float) $point[2],
            'propertyId' => null,
            'mode' => $mode,
        ];
    }

    /**
     * Matching listings as full cards (`GET /map-search/data`, JSON, throttled). With `page` the
     * list beside the map, page by page; without it the first {@see PropertySearch::MAP_LIMIT}
     * at once, and `meta.truncated` says more exist.
     */
    public function data(MapSearchRequest $request, PropertySearch $search, MapSettings $map): JsonResponse
    {
        abort_unless($map->enabled(), 404);

        $filters = $request->filters();

        if ($request->filled('page')) {
            $page = $search->mapPage($filters, $request->integer('page'));

            return response()->json([
                'data' => MapMarkerResource::list($request, $page->items()),
                'meta' => [
                    'total' => $page->total(),
                    'page' => $page->currentPage(),
                    'last_page' => $page->lastPage(),
                ],
            ]);
        }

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

    /**
     * Every matching listing as a light marker (`GET /map-search/markers`, JSON, throttled):
     * the same filters and total as {@see self::data()}. Nothing in it depends on the visitor,
     * so their browser may reuse an answer for a few seconds.
     */
    public function markers(MapSearchRequest $request, PropertySearch $search, MapSettings $map): JsonResponse
    {
        abort_unless($map->enabled(), 404);

        $results = $search->markers($request->filters());

        return response()->json([
            'data' => $results['items'],
            'meta' => [
                'total' => $results['total'],
                'limit' => PropertySearch::MARKER_LIMIT,
                'truncated' => $results['total'] > count($results['items']),
            ],
        ])->header('Cache-Control', 'private, max-age=30');
    }

    /**
     * The card of one listing, for the preview of a marker (`GET /map-search/cards/{id}`).
     */
    public function card(Request $request, int $id, PropertySearch $search, MapSettings $map): JsonResponse
    {
        abort_unless($map->enabled(), 404);

        $property = $search->card($id);

        abort_if($property === null || $property->latitude === null || $property->longitude === null, 404);

        return response()->json(['data' => MapMarkerResource::list($request, [$property])[0]]);
    }
}
