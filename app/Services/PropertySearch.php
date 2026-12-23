<?php

namespace App\Services;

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
        return $this->listingQuery($filters)
            ->paginate($perPage ?? (int) config('varatiya.search.per_page', 12))
            ->withQueryString();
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
     * The newest public listings.
     *
     * @return Collection<int, Property>
     */
    public function latest(int $limit): Collection
    {
        return $this->listingQuery(new PropertyFilters)->limit($limit)->get();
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

        $query->withinBounds($box['south'], $box['north'], $box['west'], $box['east'])
            ->whereRaw(GeoDistance::SQL.' <= ?', [...$bindings, $filters->radius + GeoDistance::BOUNDARY_TOLERANCE_KM]);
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
                ? $query->orderByRaw('distance_km is null')->orderBy('distance_km')->orderByDesc('properties.id')
                : $query->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
            default => $query->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
        };
    }
}
