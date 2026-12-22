<?php

namespace App\Services\Search;

/**
 * Validated, immutable search criteria shared by the list, map, landing and
 * nearby queries. Build it with {@see PropertyFilters::fromArray()}.
 */
final readonly class PropertyFilters
{
    public const SORTS = ['newest', 'rent_asc', 'rent_desc', 'largest', 'nearest'];

    /**
     * @param  array{kind: string, ids: list<int>}|null  $landingLocation  Slug based landing page location (any kind, may match several rows).
     * @param  array{south: float, west: float, north: float, east: float}|null  $bounds  Map viewport for "search this area".
     */
    public function __construct(
        public ?string $q = null,
        public ?string $category = null,
        public ?string $subcategory = null,
        public ?int $division = null,
        public ?int $district = null,
        public ?int $upazila = null,
        public ?int $area = null,
        public ?int $minRent = null,
        public ?int $maxRent = null,
        public ?int $bedrooms = null,
        public ?int $bathrooms = null,
        public ?string $furnishing = null,
        public ?string $tenantType = null,
        public ?int $minSize = null,
        public ?int $maxSize = null,
        public ?string $availableFrom = null,
        public bool $parking = false,
        public bool $lift = false,
        public bool $verified = false,
        public ?float $lat = null,
        public ?float $lng = null,
        public ?int $radius = null,
        public string $sort = 'newest',
        public ?array $landingLocation = null,
        public ?array $bounds = null,
    ) {}

    /**
     * Build the criteria from already validated request input.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $lat = isset($input['lat']) ? (float) $input['lat'] : null;
        $lng = isset($input['lng']) ? (float) $input['lng'] : null;

        if ($lat === null || $lng === null) {
            $lat = $lng = null;
        }

        $sort = (string) ($input['sort'] ?? 'newest');

        if (! in_array($sort, self::SORTS, true) || ($sort === 'nearest' && $lat === null && ! isset($input['bounds']))) {
            $sort = 'newest';
        }

        return new self(
            q: self::string($input['q'] ?? null),
            category: self::string($input['category'] ?? null),
            subcategory: self::string($input['subcategory'] ?? null),
            division: self::int($input['division'] ?? null),
            district: self::int($input['district'] ?? null),
            upazila: self::int($input['upazila'] ?? null),
            area: self::int($input['area'] ?? null),
            minRent: self::int($input['min_rent'] ?? null),
            maxRent: self::int($input['max_rent'] ?? null),
            bedrooms: self::int($input['bedrooms'] ?? null),
            bathrooms: self::int($input['bathrooms'] ?? null),
            furnishing: self::string($input['furnishing'] ?? null),
            tenantType: self::string($input['tenant_type'] ?? null),
            minSize: self::int($input['min_size'] ?? null),
            maxSize: self::int($input['max_size'] ?? null),
            availableFrom: self::string($input['available_from'] ?? null),
            parking: filter_var($input['parking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            lift: filter_var($input['lift'] ?? false, FILTER_VALIDATE_BOOLEAN),
            verified: filter_var($input['verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            lat: $lat,
            lng: $lng,
            radius: $lat === null ? null : self::int($input['radius'] ?? null),
            sort: $sort,
            landingLocation: $input['landing_location'] ?? null,
            bounds: $input['bounds'] ?? null,
        );
    }

    /**
     * A copy with the given (already validated) input merged over this one.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function with(array $overrides): self
    {
        return self::fromArray([...$this->toQuery(), 'landing_location' => $this->landingLocation, 'bounds' => $this->bounds, ...$overrides]);
    }

    /**
     * A copy scoped to a landing page location (slug based, may match several rows).
     *
     * @param  array{kind: string, ids: list<int>}  $location
     */
    public function withLandingLocation(array $location): self
    {
        return self::fromArray([...$this->toQuery(), 'landing_location' => $location, 'bounds' => $this->bounds]);
    }

    /**
     * Whether a search centre (GPS or a picked map point) is set.
     */
    public function hasCenter(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /**
     * The request parameters that describe these criteria (empty values omitted),
     * i.e. the shareable query string without `page`.
     *
     * @return array<string, string|int|float>
     */
    public function toQuery(): array
    {
        $query = [
            'q' => $this->q,
            'category' => $this->category,
            'subcategory' => $this->subcategory,
            'division' => $this->division,
            'district' => $this->district,
            'upazila' => $this->upazila,
            'area' => $this->area,
            'min_rent' => $this->minRent,
            'max_rent' => $this->maxRent,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'furnishing' => $this->furnishing,
            'tenant_type' => $this->tenantType,
            'min_size' => $this->minSize,
            'max_size' => $this->maxSize,
            'available_from' => $this->availableFrom,
            'parking' => $this->parking ? 1 : null,
            'lift' => $this->lift ? 1 : null,
            'verified' => $this->verified ? 1 : null,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'radius' => $this->radius,
            'sort' => $this->sort === 'newest' ? null : $this->sort,
        ];

        return array_filter($query, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Every user-facing parameter with `null` for unset ones, so the client
     * always receives the same object shape.
     *
     * @return array<string, string|int|float|bool|null>
     */
    public function toArray(): array
    {
        return [
            ...array_fill_keys(['q', 'category', 'subcategory', 'division', 'district', 'upazila', 'area', 'min_rent', 'max_rent', 'bedrooms', 'bathrooms', 'furnishing', 'tenant_type', 'min_size', 'max_size', 'available_from', 'lat', 'lng', 'radius'], null),
            ...$this->toQuery(),
            'parking' => $this->parking,
            'lift' => $this->lift,
            'verified' => $this->verified,
            'sort' => $this->sort,
        ];
    }

    /**
     * Whether any user-chosen criterion is set (landing page scope excluded).
     */
    public function isFiltered(): bool
    {
        return $this->toQuery() !== [];
    }

    private static function string(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function int(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
