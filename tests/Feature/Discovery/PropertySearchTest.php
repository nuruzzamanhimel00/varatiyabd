<?php

use App\Enums\Furnishing;
use App\Enums\TenantType;
use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Models\User;
use App\Services\PropertySearch;
use App\Services\Search\GeoDistance;
use App\Services\Search\PropertyFilters;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

function ids(array $query = [], string $path = '/properties'): array
{
    return listedIds(test()->get($path.($query === [] ? '' : '?'.http_build_query($query))));
}

it('filters by keyword in title, address and place names', function () {
    $byTitle = publicListing(['title' => 'Sunny corner flat']);
    $byAddress = publicListing(['title' => 'Plain', 'full_address' => 'Road 5, Banasree, Dhaka']);
    $area = Area::factory()->create(['name_en' => 'Bashundhara', 'name_bn' => 'বসুন্ধরা']);
    $byArea = publicListing(['title' => 'Other', 'area_id' => $area->id, 'upazila_id' => $area->upazila_id]);
    publicListing(['title' => 'Unrelated']);

    expect(ids(['q' => 'sunny']))->toBe([$byTitle->id])
        ->and(ids(['q' => 'Banasree']))->toBe([$byAddress->id])
        ->and(ids(['q' => 'bashundhara']))->toBe([$byArea->id])
        ->and(ids(['q' => 'বসুন্ধরা']))->toBe([$byArea->id]);
});

it('treats LIKE wildcards in the keyword literally', function () {
    publicListing(['title' => 'Flat A']);

    expect(ids(['q' => '%']))->toBe([])
        ->and(ids(['q' => '_']))->toBe([]);
});

it('filters by category and subcategory slug', function () {
    $category = PropertyCategory::factory()->create();
    $other = PropertyCategory::factory()->create();
    $subcategory = PropertySubcategory::factory()->create(['category_id' => $category->id]);
    $inSub = publicListing(['category_id' => $category->id, 'subcategory_id' => $subcategory->id]);
    $inCategory = publicListing(['category_id' => $category->id]);
    publicListing(['category_id' => $other->id]);

    expect(ids(['category' => $category->slug]))->toEqualCanonicalizing([$inSub->id, $inCategory->id])
        ->and(ids(['subcategory' => $subcategory->slug]))->toBe([$inSub->id]);
});

it('filters by division, district, upazila and area', function () {
    $district = District::factory()->create();
    $upazila = Upazila::factory()->create(['district_id' => $district->id]);
    $area = Area::factory()->create(['upazila_id' => $upazila->id]);
    $inArea = publicListing([
        'division_id' => $district->division_id, 'district_id' => $district->id,
        'upazila_id' => $upazila->id, 'area_id' => $area->id,
    ]);
    $inDistrictOnly = publicListing(['division_id' => $district->division_id, 'district_id' => $district->id, 'upazila_id' => null, 'area_id' => null]);
    publicListing();

    expect(ids(['division' => $district->division_id]))->toEqualCanonicalizing([$inArea->id, $inDistrictOnly->id])
        ->and(ids(['district' => $district->id]))->toEqualCanonicalizing([$inArea->id, $inDistrictOnly->id])
        ->and(ids(['upazila' => $upazila->id]))->toBe([$inArea->id])
        ->and(ids(['area' => $area->id]))->toBe([$inArea->id]);
});

it('filters by rent range, inclusive, and accepts Bangla digits and separators', function () {
    $cheap = publicListing(['monthly_rent' => 10000]);
    $mid = publicListing(['monthly_rent' => 20000]);
    $dear = publicListing(['monthly_rent' => 30000]);

    expect(ids(['min_rent' => 20000]))->toEqualCanonicalizing([$mid->id, $dear->id])
        ->and(ids(['max_rent' => 20000]))->toEqualCanonicalizing([$cheap->id, $mid->id])
        ->and(ids(['min_rent' => 10000, 'max_rent' => 20000]))->toEqualCanonicalizing([$cheap->id, $mid->id])
        ->and(ids(['min_rent' => '২০,০০০']))->toEqualCanonicalizing([$mid->id, $dear->id]);
});

it('filters bedrooms exactly, with 5 meaning five or more', function () {
    $two = publicListing(['bedrooms' => 2]);
    $five = publicListing(['bedrooms' => 5]);
    $seven = publicListing(['bedrooms' => 7]);

    expect(ids(['bedrooms' => 2]))->toBe([$two->id])
        ->and(ids(['bedrooms' => 5]))->toEqualCanonicalizing([$five->id, $seven->id]);
});

it('filters bathrooms, furnishing, size, parking, lift', function () {
    $a = publicListing(['bathrooms' => 1, 'furnishing' => Furnishing::Furnished, 'size_sqft' => 800, 'has_parking' => true, 'has_lift' => false]);
    $b = publicListing(['bathrooms' => 4, 'furnishing' => Furnishing::Unfurnished, 'size_sqft' => 1500, 'has_parking' => false, 'has_lift' => true]);

    expect(ids(['bathrooms' => 1]))->toBe([$a->id])
        ->and(ids(['bathrooms' => 4]))->toBe([$b->id])
        ->and(ids(['furnishing' => 'furnished']))->toBe([$a->id])
        ->and(ids(['min_size' => 1000]))->toBe([$b->id])
        ->and(ids(['max_size' => 1000]))->toBe([$a->id])
        ->and(ids(['parking' => 1]))->toBe([$a->id])
        ->and(ids(['lift' => 1]))->toBe([$b->id]);
});

it('matches tenant type, letting "any" listings fit families and bachelors', function () {
    $family = publicListing(['tenant_type' => TenantType::Family]);
    $bachelor = publicListing(['tenant_type' => TenantType::Bachelor]);
    $any = publicListing(['tenant_type' => TenantType::Any]);

    expect(ids(['tenant_type' => 'family']))->toEqualCanonicalizing([$family->id, $any->id])
        ->and(ids(['tenant_type' => 'bachelor']))->toEqualCanonicalizing([$bachelor->id, $any->id])
        ->and(ids(['tenant_type' => 'any']))->toBe([$any->id]);
});

it('filters by available-from date, keeping listings with no date', function () {
    $soon = publicListing(['available_from' => '2027-01-05']);
    $later = publicListing(['available_from' => '2027-03-01']);
    $immediate = publicListing(['available_from' => null]);

    expect(ids(['available_from' => '2027-01-31']))->toEqualCanonicalizing([$soon->id, $immediate->id])
        ->and(ids(['available_from' => '2027-12-31']))->toEqualCanonicalizing([$soon->id, $later->id, $immediate->id]);
});

it('filters by admin verified owners', function () {
    $verified = publicListing(['user_id' => User::factory()->approved()->seller()->adminVerified()]);
    publicListing();

    expect(ids(['verified' => 1]))->toBe([$verified->id]);
});

it('sorts by newest, rent and size', function () {
    $old = publicListing(['monthly_rent' => 30000, 'size_sqft' => 500, 'published_at' => now()->subDays(3)]);
    $new = publicListing(['monthly_rent' => 10000, 'size_sqft' => 900, 'published_at' => now()->subDay()]);
    $mid = publicListing(['monthly_rent' => 20000, 'size_sqft' => 1500, 'published_at' => now()->subDays(2)]);

    expect(ids())->toBe([$new->id, $mid->id, $old->id])
        ->and(ids(['sort' => 'rent_asc']))->toBe([$new->id, $mid->id, $old->id])
        ->and(ids(['sort' => 'rent_desc']))->toBe([$old->id, $mid->id, $new->id])
        ->and(ids(['sort' => 'largest']))->toBe([$mid->id, $new->id, $old->id]);
});

it('paginates 12 per page from config and keeps the query string in page links', function () {
    Property::factory()->approved()->count(15)->create();

    $response = $this->get('/properties?sort=rent_asc&min_rent=0');

    expect($response->inertiaProps('properties.data'))->toHaveCount(config('varatiya.search.per_page'))
        ->and($response->inertiaProps('properties.total'))->toBe(15)
        ->and($response->inertiaProps('properties.links.2.url'))->toContain('page=2', 'sort=rent_asc', 'min_rent=0');

    $second = $this->get('/properties?page=2&sort=rent_asc');

    expect($second->inertiaProps('properties.data'))->toHaveCount(3);
});

it('ignores bad parameters and still applies the valid ones', function () {
    $match = publicListing(['monthly_rent' => 15000]);
    publicListing(['monthly_rent' => 50000]);

    $response = $this->get('/properties?max_rent=20000&bedrooms=abc&sort=drop_table&category=no-such&division=9999&radius=7&lat=200&lng=90&furnishing=weird&page=zzz');

    $response->assertOk();
    expect(listedIds($response))->toBe([$match->id])
        ->and($response->inertiaProps('filters.max_rent'))->toBe(20000)
        ->and($response->inertiaProps('filters.bedrooms'))->toBeNull()
        ->and($response->inertiaProps('filters.sort'))->toBe('newest')
        ->and($response->inertiaProps('filters.category'))->toBeNull()
        ->and($response->inertiaProps('filters.lat'))->toBeNull()
        ->and($response->inertiaProps('filters.radius'))->toBeNull();
});

it('drops a max rent below the min rent instead of returning nothing', function () {
    $listing = publicListing(['monthly_rent' => 15000]);

    $response = $this->get('/properties?min_rent=10000&max_rent=5000');

    expect(listedIds($response))->toBe([$listing->id]);
});

it('does not crash on array or oversized input', function () {
    publicListing();

    $this->get('/properties?q[]=x&category[]=y&min_rent[a]=1')->assertOk();
    $this->get('/properties?q='.str_repeat('a', 500))->assertOk();
});

it('falls back to newest when sorting by nearest without coordinates', function () {
    $listing = publicListing();

    $response = $this->get('/properties?sort=nearest');

    expect($response->inertiaProps('filters.sort'))->toBe('newest')
        ->and(listedIds($response))->toBe([$listing->id]);
});

/*
| Radius search
*/

it('computes distances like the known Dhaka reference pairs', function () {
    // Gulshan 1 to Uttara Sector 3 is about 10.4 km; Dhaka to Chattogram about 214 km.
    expect(GeoDistance::between(23.7806, 90.4167, 23.8728, 90.3984))->toBeBetween(10.0, 11.0)
        ->and(GeoDistance::between(23.8103, 90.4125, 22.3569, 91.7832))->toBeBetween(210.0, 218.0)
        ->and(GeoDistance::between(23.81, 90.41, 23.81, 90.41))->toBe(0.0);
});

it('returns SQL distances that match the PHP haversine', function () {
    $uttara = publicListing(['latitude' => 23.8728, 'longitude' => 90.3984]);

    $found = app(PropertySearch::class)->query(new PropertyFilters(lat: 23.7806, lng: 90.4167))->first();

    expect((float) $found->distance_km)->toEqualWithDelta(GeoDistance::between(23.7806, 90.4167, 23.8728, 90.3984), 0.001);
});

it('includes listings inside the radius and excludes those outside it', function () {
    $gulshan = publicListing(['latitude' => 23.7806, 'longitude' => 90.4167]);
    $uttara = publicListing(['latitude' => 23.8728, 'longitude' => 90.3984]);   // 10.4 km away
    $savar = publicListing(['latitude' => 23.8583, 'longitude' => 90.2667]);    // about 17 km away
    $chattogram = publicListing(['latitude' => 22.3569, 'longitude' => 91.7832]);
    publicListing(['latitude' => null, 'longitude' => null]);

    $near = fn (int $radius) => ids(['lat' => 23.7806, 'lng' => 90.4167, 'radius' => $radius, 'sort' => 'nearest']);

    expect($near(5))->toBe([$gulshan->id])
        ->and($near(10))->toBe([$gulshan->id])
        ->and($near(15))->toBe([$gulshan->id, $uttara->id])
        ->and($near(20))->toBe([$gulshan->id, $uttara->id, $savar->id])
        ->and($near(30))->toBe([$gulshan->id, $uttara->id, $savar->id])
        ->and(ids(['lat' => 23.7806, 'lng' => 90.4167, 'radius' => 30]))->not->toContain($chattogram->id);
});

it('treats the circle boundary as inside', function () {
    $listing = publicListing(['latitude' => 23.8728, 'longitude' => 90.3984]);
    $distance = GeoDistance::between(23.7806, 90.4167, 23.8728, 90.3984);

    $filters = fn (float $radius) => new PropertyFilters(lat: 23.7806, lng: 90.4167, radius: (int) $radius);
    $search = app(PropertySearch::class);

    // Exactly on the boundary: radius is a whole number in the UI, so pin the listing at that distance.
    $onBoundary = publicListing(['latitude' => 23.7806 + (10 / 111.195), 'longitude' => 90.4167]);

    $inside = $search->query(new PropertyFilters(lat: 23.7806, lng: 90.4167, radius: 10))->pluck('properties.id')->all();

    expect($inside)->toContain($onBoundary->id)
        ->and($inside)->not->toContain($listing->id)
        ->and($distance)->toBeGreaterThan(10.0);
});

it('prefilters with a bounding box that contains the whole circle', function () {
    foreach ([[23.8, 90.4, 30], [23.8, 90.4, 1], [60.0, 10.0, 20], [-33.0, 151.0, 15]] as [$lat, $lng, $radius]) {
        $box = GeoDistance::boundingBox($lat, $lng, $radius);

        foreach ([0, 45, 90, 135, 180, 225, 270, 315] as $bearing) {
            $b = deg2rad($bearing);
            $d = $radius / GeoDistance::EARTH_RADIUS_KM;
            $pointLat = asin(sin(deg2rad($lat)) * cos($d) + cos(deg2rad($lat)) * sin($d) * cos($b));
            $pointLng = deg2rad($lng) + atan2(sin($b) * sin($d) * cos(deg2rad($lat)), cos($d) - sin(deg2rad($lat)) * sin($pointLat));

            expect(rad2deg($pointLat))->toBeBetween($box['south'], $box['north'])
                ->and(rad2deg($pointLng))->toBeBetween($box['west'], $box['east']);
        }
    }
});

it('skips the distance check only for points inside the circle', function () {
    foreach ([[23.8, 90.4, 1], [23.8, 90.4, 30], [20.5, 92.3, 100], [26.6, 88.4, 100]] as [$lat, $lng, $radius]) {
        $box = GeoDistance::innerBox($lat, $lng, $radius);

        foreach ([$box['south'], $lat, $box['north']] as $pointLat) {
            foreach ([$box['west'], $lng, $box['east']] as $pointLng) {
                expect(GeoDistance::between($lat, $lng, $pointLat, $pointLng))->toBeLessThan((float) $radius);
            }
        }
    }
});

it('finds exactly the listings within the radius, in order, page by page', function () {
    // A grid that covers the inner box, the ring around it and the corners outside the circle.
    $category = PropertyCategory::factory()->create();
    $owner = User::factory()->approved()->seller()->create();
    $expected = [];

    foreach (range(-4, 4) as $row) {
        foreach (range(-4, 4) as $column) {
            $lat = round(23.8 + $row * 0.0121, 7);
            $lng = round(90.4 + $column * 0.0133, 7);
            $listing = publicListing(['latitude' => $lat, 'longitude' => $lng, 'category_id' => $category->id, 'user_id' => $owner->id]);
            $km = GeoDistance::between(23.8, 90.4, $lat, $lng);

            if ($km <= 5) {
                $expected[$listing->id] = $km;
            }
        }
    }

    $filters = PropertyFilters::fromArray(['lat' => 23.8, 'lng' => 90.4, 'radius' => 5, 'sort' => 'nearest']);
    $search = app(PropertySearch::class);
    $first = $search->mapPage($filters, 1);
    $found = collect(range(1, $first->lastPage()))->flatMap(fn (int $page) => $search->mapPage($filters, $page)->items());

    expect($expected)->not->toBeEmpty()
        ->and(count($expected))->toBeGreaterThan(PropertySearch::MAP_PAGE_SIZE)->toBeLessThan(81)
        ->and($first->total())->toBe(count($expected))
        ->and($found->pluck('id')->sort()->values()->all())->toBe(collect($expected)->keys()->sort()->values()->all())
        ->and($found->pluck('id')->all())->toBe(array_column($search->markers($filters)['items'], 'id'));

    foreach ($found as $listing) {
        expect((float) $listing->getAttribute('distance_km'))->toEqualWithDelta($expected[$listing->id], 0.0001);
    }

    expect($found->map(fn (Property $listing): float => round((float) $listing->getAttribute('distance_km'), 6))->all())
        ->toBe($found->map(fn (Property $listing): float => round((float) $listing->getAttribute('distance_km'), 6))->sort()->values()->all());
});

it('puts listings without coordinates last when sorting by nearest without a radius', function () {
    $near = publicListing(['latitude' => 23.78, 'longitude' => 90.41]);
    $far = publicListing(['latitude' => 24.9, 'longitude' => 91.87]);
    $unknown = publicListing(['latitude' => null, 'longitude' => null]);

    expect(ids(['lat' => 23.78, 'lng' => 90.41, 'sort' => 'nearest']))->toBe([$near->id, $far->id, $unknown->id]);
});

it('uses the haversine expression MySQL can run', function () {
    expect(GeoDistance::SQL)->toContain('asin(sqrt(pow(sin(', 'radians(properties.latitude)')
        ->and(GeoDistance::SQL)->not->toContain('least(', 'greatest(', 'ST_Distance')
        ->and(GeoDistance::bindings(23.78, 90.41))->toBe([deg2rad(23.78), cos(deg2rad(23.78)), deg2rad(90.41)]);

    $raw = app(PropertySearch::class)
        ->query(new PropertyFilters(lat: 23.78, lng: 90.41, radius: 10))
        ->toRawSql();
    $raw = str_replace('`', '"', $raw);

    expect($raw)->toContain('"properties"."latitude" between', '"properties"."longitude" between', 'as distance_km', '<= 10.000001');
});

/*
| N+1 guard
*/

it('uses the same number of queries however many listings are on the page', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->get('/properties')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    publicListing();
    $this->get('/properties'); // warm the reference data cache
    $withOne = $count();

    Property::factory()->approved()->withImages(2)->count(9)->create();
    $withTen = $count();

    expect($withTen)->toBe($withOne);
});

it('keeps the map endpoint free of N+1 queries too', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        test()->getJson('/map-search/data?lat=23.81&lng=90.41&radius=10')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    publicListing(['latitude' => 23.81, 'longitude' => 90.41]);
    $count();
    $withOne = $count();

    Property::factory()->approved()->nearDhaka()->withImages(2)->count(8)->create();
    $withNine = $count();

    expect($withNine)->toBe($withOne);
});

it('escapes LIKE wildcards with a portable character so MySQL accepts the SQL', function () {
    $literal = publicListing(['title' => '100% bright!']);
    publicListing(['title' => '100x bright']);

    expect(ids(['q' => '100%']))->toBe([$literal->id])
        ->and(ids(['q' => 'bright!']))->toBe([$literal->id]);

    DB::enableQueryLog();
    ids(['q' => 'mirpur']);
    $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($sql)->toContain("ESCAPE '!'")->not->toContain("ESCAPE '\\'");
});

it('writes the page number of a later list page with Bangla digits in the title', function () {
    foreach (range(1, 14) as $i) {
        publicListing();
    }

    $this->get('/properties?page=2')->assertInertia(
        fn ($page) => $page->where('seo.title', fn ($title) => str_contains($title, '২')),
    );
});
