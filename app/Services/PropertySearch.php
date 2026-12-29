<?php

namespace App\Services;

use App\Enums\MapMarkerType;
use App\Enums\PropertyStatus;
use App\Enums\TenantType;
use App\Enums\UserStatus;
use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Models\User;
use App\Services\Search\GeoDistance;
use App\Services\Search\PropertyFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The single code path behind the list, map, landing and nearby queries.
 * Every query starts from {@see Property::scopePubliclyVisible()}.
 */
final class PropertySearch
{
    /** Most markers the map endpoint returns; beyond this the UI asks to zoom in. */
    public const MAP_LIMIT = 200;

    /** Most light markers the map draws (clustered in the browser). */
    public const MARKER_LIMIT = 2000;

    /** Cards per page of the list beside the map. */
    public const MAP_PAGE_SIZE = 30;

    /** Radius used for the "nearby listings" block on a details page. */
    public const NEARBY_RADIUS_KM = 5;

    /** Bedrooms / bathrooms at or above these values mean "N or more". */
    public const BEDROOMS_OPEN_ENDED = 5;

    public const BATHROOMS_OPEN_ENDED = 4;

    /**
     * Publicly visible listings narrowed by the filters; distance is selected
     * as `distance_km` when a centre is set. No ordering or eager loading.
     *
     * @return Builder<Property>
     */
    public function query(PropertyFilters $filters): Builder
    {
        $query = Property::query()->publiclyVisible();

        $this->applyKeyword($query, $filters->q);
        $this->applyCatalog($query, $filters);
        $this->applyLocation($query, $filters);
        $this->applyAttributes($query, $filters);
        $this->applyGeo($query, $filters);

        return $query;
    }

    /**
     * The filtered query with card relations eager loaded and the sort applied.
     *
     * @return Builder<Property>
     */
    public function listingQuery(PropertyFilters $filters): Builder
    {
        $query = $this->query($filters)->with($this->cardRelations());

        $this->applySort($query, $filters);

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, Property>
     */
    public function paginate(PropertyFilters $filters, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->cardPage($this->query($filters), $filters, $perPage ?? (int) config('varatiya.search.per_page', 12))
            ->withQueryString();
    }

    /**
     * One page of cards. The database sorts only ids and then loads that page's cards: sorting
     * whole rows, descriptions included, takes twice as long with tens of thousands of listings.
     *
     * @param  Builder<Property>  $matches
     * @return LengthAwarePaginator<int, Property>
     */
    private function cardPage(Builder $matches, PropertyFilters $filters, int $perPage, ?int $page = null): LengthAwarePaginator
    {
        $matches->select('properties.id');
        $this->selectDistance($matches, $filters);
        $this->applySort($matches, $filters);

        $results = $matches->paginate($perPage, page: $page);
        $order = array_flip($results->getCollection()->modelKeys());

        // The filters apply again, so a listing hidden in between cannot slip through.
        $cards = $order === [] ? new Collection : $this->query($filters)
            ->with($this->cardRelations())
            ->whereKey(array_keys($order))
            ->get()
            ->sortBy(static fn (Property $property): int => $order[$property->id])
            ->values();

        return $results->setCollection($cards);
    }

    /**
     * Listings with coordinates for the map, capped at {@see self::MAP_LIMIT}.
     *
     * @return array{items: Collection<int, Property>, total: int}
     */
    public function mapResults(PropertyFilters $filters): array
    {
        $query = $this->listingQuery($filters)
            ->whereNotNull('properties.latitude')
            ->whereNotNull('properties.longitude');

        $total = (clone $query)->toBase()->getCountForPagination();

        return [
            'items' => $query->limit(self::MAP_LIMIT)->get(),
            'total' => $total,
        ];
    }

    /**
     * One page of the list beside the map: the same listings as {@see self::markers()}, as full cards.
     *
     * @return LengthAwarePaginator<int, Property>
     */
    public function mapPage(PropertyFilters $filters, int $page): LengthAwarePaginator
    {
        $matches = $this->query($filters)
            ->whereNotNull('properties.latitude')
            ->whereNotNull('properties.longitude');

        return $this->cardPage($matches, $filters, self::MAP_PAGE_SIZE, $page);
    }

    /**
     * Just enough of every matching listing to draw a marker, in list order and
     * capped at {@see self::MARKER_LIMIT}.
     *
     * @return array{items: list<array{id: int, lat: float, lng: float, rent: int, type: string}>, total: int}
     */
    public function markers(PropertyFilters $filters): array
    {
        $query = $this->query($filters)
            ->whereNotNull('properties.latitude')
            ->whereNotNull('properties.longitude');
        $columns = ['id', 'latitude', 'longitude', 'monthly_rent', 'category_id', 'subcategory_id'];

        $query->select(array_map(static fn (string $column): string => "properties.{$column}", $columns));

        $this->selectDistance($query, $filters);
        $this->applySort($query, $filters);

        $rows = $query->limit(self::MARKER_LIMIT)->toBase()->get();
        $categories = PropertyCategory::query()->pluck('slug', 'id');
        $subcategories = PropertySubcategory::query()->pluck('slug', 'id');

        $items = $rows->map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'lat' => (float) $row->latitude,
            'lng' => (float) $row->longitude,
            'rent' => (int) $row->monthly_rent,
            'type' => MapMarkerType::fromSlugs($categories->get($row->category_id), $subcategories->get($row->subcategory_id))->value,
        ])->all();

        return [
            'items' => array_values($items),
            'total' => count($items) < self::MARKER_LIMIT ? count($items) : $query->toBase()->getCountForPagination(),
        ];
    }

    /**
     * The card of one publicly visible listing, or null.
     */
    public function card(int $id): ?Property
    {
        return Property::query()->publiclyVisible()->with($this->cardRelations())->find($id);
    }

    /**
     * The newest public listings.
     *
     * @return Collection<int, Property>
     */
    public function latest(int $limit): Collection
    {
        return $this->listingQuery(new PropertyFilters)->limit($limit)->get();
    }

    /**
     * Listings by id, in that order, without those the public may not see (any more).
     *
     * @param  list<int>  $ids
     * @return Collection<int, Property>
     */
    public function featured(array $ids, int $limit): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $order = array_flip(array_values(array_unique($ids)));

        return Property::query()
            ->publiclyVisible()
            ->with($this->cardRelations())
            ->whereKey(array_keys($order))
            ->get()
            ->sortBy(static fn (Property $property): int => $order[$property->id])
            ->take($limit)
            ->values();
    }

    /**
     * Other public listings near this one (within 5 km, else the same area / district).
     *
     * @return Collection<int, Property>
     */
    public function nearby(Property $property, int $limit = 6): Collection
    {
        if ($property->latitude !== null && $property->longitude !== null) {
            $filters = new PropertyFilters(
                lat: $property->latitude,
                lng: $property->longitude,
                radius: self::NEARBY_RADIUS_KM,
                sort: 'nearest',
            );
        } else {
            $filters = new PropertyFilters(
                division: null,
                district: $property->area_id === null && $property->upazila_id === null ? $property->district_id : null,
                upazila: $property->area_id === null ? $property->upazila_id : null,
                area: $property->area_id,
            );
        }

        return $this->listingQuery($filters)
            ->where('properties.id', '!=', $property->id)
            ->limit($limit)
            ->get();
    }

    /**
     * The listing for a details page, only if the public may see it.
     *
     * Approved listings must pass the shared visibility scope. A rented
     * listing stays reachable (the page shows a "rented" banner) as long as
     * its owner account is still approved.
     *
     * The owner's `phone` is loaded only so {@see ContactReveal::availableTypes()}
     * can tell whether a call button is possible; no resource serialises it.
     */
    public function findForShow(int $id): ?Property
    {
        $relations = [
            'category:id,name_bn,name_en,slug',
            'subcategory:id,category_id,name_bn,name_en,slug',
            'division:id,name_bn,name_en,slug',
            'district:id,division_id,name_bn,name_en,slug',
            'city:id,district_id,name_bn,name_en',
            'upazila:id,district_id,name_bn,name_en,slug',
            'area:id,upazila_id,name_bn,name_en,slug',
            'owner:id,name,phone,avatar_path,email_verified_at,phone_verified_at,admin_verified_at,created_at',
            'images',
            'attributeValues.definition.subcategories',
        ];

        $visible = Property::query()->publiclyVisible()->with($relations)->find($id);

        if ($visible !== null) {
            return $visible;
        }

        return Property::query()
            ->with($relations)
            ->where('status', PropertyStatus::Rented->value)
            ->whereIn('user_id', User::query()->select('id')->where('status', UserStatus::Approved->value))
            ->find($id);
    }

    /**
     * Relations a listing card needs (kept narrow; no N+1).
     *
     * @return list<string>
     */
    public function cardRelations(): array
    {
        return [
            'category:id,name_bn,name_en,slug',
            'district:id,name_bn,name_en',
            'upazila:id,name_bn,name_en',
            'area:id,name_bn,name_en',
            'owner:id,name,admin_verified_at',
            'coverImage',
        ];
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyKeyword(Builder $query, ?string $keyword): void
    {
        if ($keyword === null) {
            return;
        }

        $terms = array_slice(preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);

        foreach ($terms as $term) {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

            $query->where(function (Builder $query) use ($pattern): void {
                foreach (['properties.title', 'properties.full_address', 'properties.road_address'] as $column) {
                    $query->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$pattern]);
                }

                $query->orWhereIn('properties.area_id', $this->locationIdsLike(Area::query(), $pattern))
                    ->orWhereIn('properties.upazila_id', $this->locationIdsLike(Upazila::query(), $pattern))
                    ->orWhereIn('properties.district_id', $this->locationIdsLike(District::query(), $pattern));
            });
        }
    }

    /**
     * @template TModel of Area|Upazila|District
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function locationIdsLike(Builder $query, string $pattern): Builder
    {
        return $query->select('id')->where(function (Builder $query) use ($pattern): void {
            $query->whereRaw("name_en LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("name_bn LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyCatalog(Builder $query, PropertyFilters $filters): void
    {
        if ($filters->category !== null) {
            $query->whereIn('properties.category_id', PropertyCategory::query()->select('id')->where('slug', $filters->category));
        }

        if ($filters->subcategory !== null) {
            $query->whereIn('properties.subcategory_id', PropertySubcategory::query()->select('id')->where('slug', $filters->subcategory));
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyLocation(Builder $query, PropertyFilters $filters): void
    {
        foreach (['division', 'district', 'upazila', 'area'] as $kind) {
            if ($filters->{$kind} !== null) {
                $query->where("properties.{$kind}_id", $filters->{$kind});
            }
        }

        if ($filters->landingLocation !== null) {
            $query->whereIn("properties.{$filters->landingLocation['kind']}_id", $filters->landingLocation['ids']);
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyAttributes(Builder $query, PropertyFilters $filters): void
    {
        if ($filters->minRent !== null) {
            $query->where('properties.monthly_rent', '>=', $filters->minRent);
        }

        if ($filters->maxRent !== null) {
            $query->where('properties.monthly_rent', '<=', $filters->maxRent);
        }

        if ($filters->bedrooms !== null) {
            $filters->bedrooms >= self::BEDROOMS_OPEN_ENDED
                ? $query->where('properties.bedrooms', '>=', $filters->bedrooms)
                : $query->where('properties.bedrooms', $filters->bedrooms);
        }

        if ($filters->bathrooms !== null) {
            $filters->bathrooms >= self::BATHROOMS_OPEN_ENDED
                ? $query->where('properties.bathrooms', '>=', $filters->bathrooms)
                : $query->where('properties.bathrooms', $filters->bathrooms);
        }

        if ($filters->furnishing !== null) {
            $query->where('properties.furnishing', $filters->furnishing);
        }

        if ($filters->tenantType !== null) {
            $query->whereIn('properties.tenant_type', match ($filters->tenantType) {
                TenantType::Family->value => [TenantType::Family->value, TenantType::Any->value],
                TenantType::Bachelor->value => [TenantType::Bachelor->value, TenantType::Any->value],
                default => [TenantType::Any->value],
            });
        }

        if ($filters->minSize !== null) {
            $query->where('properties.size_sqft', '>=', $filters->minSize);
        }

        if ($filters->maxSize !== null) {
            $query->where('properties.size_sqft', '<=', $filters->maxSize);
        }

        if ($filters->availableFrom !== null) {
            $query->where(function (Builder $query) use ($filters): void {
                $query->whereNull('properties.available_from')
                    ->orWhereDate('properties.available_from', '<=', $filters->availableFrom);
            });
        }

        foreach (['parking' => 'has_parking', 'lift' => 'has_lift'] as $filter => $column) {
            if ($filters->{$filter}) {
                $query->where("properties.{$column}", true);
            }
        }

        if ($filters->verified) {
            $query->whereIn('properties.user_id', User::query()->select('id')->whereNotNull('admin_verified_at'));
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applyGeo(Builder $query, PropertyFilters $filters): void
    {
        if ($filters->bounds !== null) {
            $query->withinBounds(
                $filters->bounds['south'],
                $filters->bounds['north'],
                $filters->bounds['west'],
                $filters->bounds['east'],
            );
        }

        if (! $filters->hasCenter()) {
            return;
        }

        /** @var float $lat */
        $lat = $filters->lat;
        /** @var float $lng */
        $lng = $filters->lng;

        $bindings = GeoDistance::bindings($lat, $lng);

        $query->select('properties.*')->selectRaw(GeoDistance::SQL.' as distance_km', $bindings);

        if ($filters->radius === null) {
            return;
        }

        $box = GeoDistance::boundingBox($lat, $lng, $filters->radius);

        $inner = GeoDistance::innerBox($lat, $lng, $filters->radius);

        $query->withinBounds($box['south'], $box['north'], $box['west'], $box['east'])
            ->where(function (Builder $query) use ($inner, $bindings, $filters): void {
                $query->where(fn (Builder $query) => $query->withinBounds($inner['south'], $inner['north'], $inner['west'], $inner['east']))
                    // `+ 0`: PDO binds floats as text, and SQLite sorts every number below any text.
                    ->orWhereRaw(GeoDistance::SQL.' <= ? + 0', [...$bindings, $filters->radius + GeoDistance::BOUNDARY_TOLERANCE_KM]);
            });
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function selectDistance(Builder $query, PropertyFilters $filters): void
    {
        if ($filters->lat !== null && $filters->lng !== null) {
            $query->selectRaw(GeoDistance::SQL.' as distance_km', GeoDistance::bindings($filters->lat, $filters->lng));
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    private function applySort(Builder $query, PropertyFilters $filters): void
    {
        match ($filters->sort) {
            'rent_asc' => $query->orderBy('properties.monthly_rent')->orderByDesc('properties.id'),
            'rent_desc' => $query->orderByDesc('properties.monthly_rent')->orderByDesc('properties.id'),
            'largest' => $query->orderByDesc('properties.size_sqft')->orderByDesc('properties.id'),
            'nearest' => $filters->hasCenter()
                ? $query->orderByRaw('properties.latitude is null or properties.longitude is null')->orderBy('distance_km')->orderByDesc('properties.id')
                : $query->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
            default => $query->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
        };
    }
}
