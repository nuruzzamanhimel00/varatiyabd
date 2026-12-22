<?php

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Upazila;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

it('shows a category landing page prefiltered to that category', function () {
    $category = PropertyCategory::factory()->create(['name_bn' => 'ফ্ল্যাট', 'name_en' => 'Flat']);
    $other = PropertyCategory::factory()->create();
    $inCategory = publicListing(['category_id' => $category->id]);
    publicListing(['category_id' => $other->id]);

    $response = $this->get("/category/{$category->slug}")->assertOk();

    expect(listedIds($response))->toBe([$inCategory->id])
        ->and($response->inertiaProps('landing.heading'))->toBe('ফ্ল্যাট ভাড়া')
        ->and($response->inertiaProps('landing.intro'))->toContain('১')
        ->and($response->inertiaProps('landing.related'))->toHaveCount(1)
        ->and($response->inertiaProps('locked'))->toBe(['category'])
        ->and($response->inertiaProps('seo.canonical'))->toEndWith("/category/{$category->slug}")
        ->and($response->inertiaProps('seo.robots'))->toBe('index,follow');

    expect($this->get("/en/category/{$category->slug}")->inertiaProps('landing.heading'))->toBe('Flat for rent');
});

it('ignores a conflicting category in the query string on a category page', function () {
    $category = PropertyCategory::factory()->create();
    $other = PropertyCategory::factory()->create();
    $inCategory = publicListing(['category_id' => $category->id]);
    publicListing(['category_id' => $other->id]);

    expect(listedIds($this->get("/category/{$category->slug}?category={$other->slug}")))->toBe([$inCategory->id]);
});

it('returns 404 for an unknown or inactive category', function () {
    $inactive = PropertyCategory::factory()->inactive()->create();

    $this->get('/category/does-not-exist')->assertNotFound();
    $this->get("/category/{$inactive->slug}")->assertNotFound();
});

it('marks an empty landing page noindex and explains it', function () {
    $category = PropertyCategory::factory()->create();

    $response = $this->get("/category/{$category->slug}")->assertOk();

    expect(listedIds($response))->toBe([])
        ->and($response->inertiaProps('seo.robots'))->toBe('noindex,follow')
        ->and($response->inertiaProps('landing.intro'))->toContain('বিজ্ঞাপন নেই');
});

it('shows location landing pages for each kind', function () {
    $district = District::factory()->create();
    $upazila = Upazila::factory()->create(['district_id' => $district->id]);
    $area = Area::factory()->create(['upazila_id' => $upazila->id]);
    $listing = publicListing([
        'division_id' => $district->division_id, 'district_id' => $district->id,
        'upazila_id' => $upazila->id, 'area_id' => $area->id,
    ]);
    publicListing();

    foreach ([
        'division' => $district->division,
        'district' => $district,
        'upazila' => $upazila,
        'area' => $area,
    ] as $kind => $place) {
        $response = $this->get("/location/{$kind}/{$place->slug}")->assertOk();

        expect(listedIds($response))->toBe([$listing->id])
            ->and($response->inertiaProps('locked'))->toBe([$kind])
            ->and($response->inertiaProps('landing.heading'))->toContain($place->name_bn);
    }
});

it('covers every place that shares a slug', function () {
    $first = District::factory()->create(['slug' => 'sadar']);
    $second = District::factory()->create(['slug' => 'sadar']);
    $a = publicListing(['division_id' => $first->division_id, 'district_id' => $first->id]);
    $b = publicListing(['division_id' => $second->division_id, 'district_id' => $second->id]);

    expect(listedIds($this->get('/location/district/sadar')))->toEqualCanonicalizing([$a->id, $b->id]);
});

it('links child places on location landing pages', function () {
    $division = Division::factory()->create();
    $districts = District::factory()->count(2)->create(['division_id' => $division->id]);

    $related = $this->get("/location/division/{$division->slug}")->inertiaProps('landing.related');

    expect(array_column($related, 'url'))->toEqualCanonicalizing([
        "/location/district/{$districts[0]->slug}",
        "/location/district/{$districts[1]->slug}",
    ]);
});

it('returns 404 for unknown places and unknown kinds', function () {
    $this->get('/location/district/nowhere')->assertNotFound();
    $this->get('/location/country/bangladesh')->assertNotFound();
    $this->get('/location/district')->assertNotFound();
});

it('does not 404 an inactive place silently into a different one', function () {
    $district = District::factory()->inactive()->create();

    $this->get("/location/district/{$district->slug}")->assertNotFound();
});

it('renders the home page with real data and empty states', function () {
    $empty = $this->get('/')->assertOk();

    expect($empty->inertiaProps('latest'))->toBe([])
        ->and($empty->inertiaProps('popularAreas'))->toBe([])
        ->and($empty->inertiaProps('publicTotal'))->toBe(0);
});

it('lists the latest listings, category counts and popular areas on the home page', function () {
    $category = PropertyCategory::factory()->create(['name_bn' => 'দোকান', 'name_en' => 'Shop']);
    $area = Area::factory()->create();

    $shown = Property::factory()->approved()->withImages(1)->create(['category_id' => $category->id, 'area_id' => $area->id, 'upazila_id' => $area->upazila_id]);
    Property::factory()->approved()->create(['category_id' => $category->id, 'area_id' => $area->id, 'upazila_id' => $area->upazila_id]);
    Property::factory()->pending()->create(['category_id' => $category->id]);
    Property::factory()->rented()->create(['category_id' => $category->id]);

    $response = $this->get('/')->assertOk();

    $tile = collect($response->inertiaProps('categories'))->firstWhere('slug', $category->slug);

    expect($tile['count'])->toBe(2)
        ->and($tile['name'])->toBe('দোকান')
        ->and($response->inertiaProps('latest'))->toHaveCount(2)
        ->and(array_column($response->inertiaProps('latest'), 'id'))->toContain($shown->id)
        ->and($response->inertiaProps('publicTotal'))->toBe(2)
        ->and($response->inertiaProps('popularAreas.0.slug'))->toBe($area->slug)
        ->and($response->inertiaProps('popularAreas.0.count'))->toBe(2)
        ->and($response->inertiaProps('seo.json_ld.@type'))->toBe('WebSite');
});

it('serves the English home page in English', function () {
    $category = PropertyCategory::factory()->create(['name_bn' => 'দোকান', 'name_en' => 'Shop']);

    $response = $this->get('/en')->assertOk();

    expect(collect($response->inertiaProps('categories'))->firstWhere('slug', $category->slug)['name'])->toBe('Shop')
        ->and($response->inertiaProps('seo.canonical'))->toEndWith('/en');
});

it('noindexes filtered and thin list pages but not the plain list', function () {
    publicListing();

    expect($this->get('/properties')->inertiaProps('seo.robots'))->toBe('index,follow')
        ->and($this->get('/properties?bedrooms=2')->inertiaProps('seo.robots'))->toBe('noindex,follow')
        ->and($this->get('/properties?bedrooms=2')->inertiaProps('seo.canonical'))->toEndWith('/properties')
        ->and($this->get('/properties?page=2')->inertiaProps('seo.canonical'))->toEndWith('/properties?page=2');
});
