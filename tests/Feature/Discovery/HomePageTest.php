<?php

use App\Models\Area;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\User;
use App\Services\Settings;
use App\Support\PropertyUrl;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

it('shows every section with text and existing pictures before an admin changes anything', function (string $url): void {
    $sections = $this->get($url)->assertOk()->inertiaProps('sections');

    expect(array_column($sections, 'key'))->toBe(['hero', 'categories', 'featured', 'story', 'map', 'latest', 'areas', 'how', 'approval', 'why', 'visit', 'owner', 'faq']);

    foreach ($sections as $section) {
        expect($section['title'])->not->toBeEmpty()->not->toStartWith('home.')
            ->and($section['subtitle'])->not->toStartWith('home.');
    }

    $pictures = [...array_column($sections[0]['slides'], 'image'), ...array_values($sections[1]['images']), ...array_filter(array_column($sections, 'image'))];
    expect($pictures)->toHaveCount(9);

    foreach ($pictures as $picture) {
        foreach (explode(', ', $picture['srcset']) as $entry) {
            expect(public_path(ltrim(explode(' ', $entry)[0], '/')))->toBeFile();
        }
    }
})->with(['/', '/en']);

it('still renders before the table exists', function (): void {
    Schema::drop('home_sections');

    expect($this->get('/')->assertOk()->inertiaProps('sections'))->toHaveCount(13);
});

it('features listings with a photo, verified owners first, and never a hidden one', function (): void {
    $verified = User::factory()->create(['admin_verified_at' => now()]);
    $plain = publicListing(['published_at' => now()]);
    $trusted = publicListing(['published_at' => now()->subDays(5), 'user_id' => $verified->id]);
    publicListing([], 0);
    Property::factory()->pending()->withImages(1)->create();
    Property::factory()->rented()->withImages(1)->create();
    publicListing(['user_id' => User::factory()->create(['status' => 'suspended'])->id]);

    $response = $this->get('/');

    expect(listedIds($response, 'featured'))->toBe([$trusted->id, $plain->id])
        ->and($response->getContent())->not->toContain($verified->email);
});

it('counts listings per property type and lists areas and districts', function (): void {
    $category = PropertyCategory::factory()->create();
    $type = PropertySubcategory::factory()->create(['category_id' => $category->id]);
    $area = Area::factory()->create();
    publicListing(['category_id' => $category->id, 'subcategory_id' => $type->id, 'area_id' => $area->id, 'upazila_id' => $area->upazila_id]);

    $response = $this->get('/');
    $tile = collect($response->inertiaProps('categories'))->firstWhere('slug', $category->slug);

    expect($tile['subcategories'][0])->slug->toBe($type->slug)->count->toBe(1)
        ->and($response->inertiaProps('popularAreas.0.image'))->toBeString()
        ->and($response->inertiaProps('recentAreas.0.slug'))->toBe($area->slug)
        ->and($response->inertiaProps('popularDistricts.0.count'))->toBe(1);
});

it('leaves out the map section while the map is switched off', function (): void {
    app(Settings::class)->update('map', ['enabled' => false]);

    expect(array_column($this->get('/')->inertiaProps('sections'), 'key'))->not->toContain('map');
});

it('shares the menu categories and areas in the page language', function (): void {
    $category = PropertyCategory::factory()->create(['name_bn' => 'দোকান', 'name_en' => 'Shop']);
    $area = Area::factory()->create(['name_bn' => 'উত্তরা', 'name_en' => 'Uttara']);
    publicListing(['category_id' => $category->id, 'area_id' => $area->id, 'upazila_id' => $area->upazila_id]);

    expect(array_column($this->get('/about')->inertiaProps('siteNav.categories'), 'name'))->toContain('দোকান')
        ->and($this->get('/en/about')->inertiaProps('siteNav.areas'))->toBe([['kind' => 'area', 'slug' => $area->slug, 'name' => 'Uttara']]);
});

it('describes the questions to search engines', function (): void {
    $response = $this->get('/');

    expect($response->inertiaProps('seo.json_ld.hasPart.@type'))->toBe('FAQPage')
        ->and($response->inertiaProps('seo.json_ld.hasPart.mainEntity'))->toHaveCount(5);
});

it('opens the search with the filters the home page sends', function (): void {
    $category = PropertyCategory::factory()->create();
    $type = PropertySubcategory::factory()->create(['category_id' => $category->id]);
    $match = publicListing(['category_id' => $category->id, 'subcategory_id' => $type->id, 'monthly_rent' => 15000]);
    publicListing(['category_id' => $category->id, 'subcategory_id' => $type->id, 'monthly_rent' => 45000]);
    publicListing(['monthly_rent' => 10000]);

    expect(listedIds($this->get("/properties?category={$category->slug}&subcategory={$type->slug}&district={$match->district_id}&max_rent=20000")))->toBe([$match->id]);
});

it('shows real totals and leaves out accounts and listings that are not public', function (): void {
    $owner = User::factory()->seller()->adminVerified()->create();
    User::factory()->seller()->pending()->create();
    User::factory()->seller()->suspended()->adminVerified()->create();
    User::factory()->buyer()->count(2)->create();
    User::factory()->buyer()->blocked()->create();
    publicListing(['user_id' => $owner->id]);
    Property::factory()->pending()->create(['user_id' => $owner->id]);
    Property::factory()->rented()->create(['user_id' => $owner->id]);

    $response = $this->get('/');

    expect(array_column($response->inertiaProps('counters'), 'count', 'source'))
        ->toBe(['listings' => 1, 'owners' => 1, 'renters' => 2, 'areas' => 1, 'verified' => 1, 'rented' => 1])
        ->and(array_column($response->inertiaProps('sections'), 'key'))->toContain('stats');
});

it('hides the numbers section with fewer than three numbers to show', function (): void {
    publicListing(['user_id' => User::factory()->create()->id]);

    $response = $this->get('/');

    expect($response->inertiaProps('counters'))->toBe([])
        ->and(array_column($response->inertiaProps('sections'), 'key'))->not->toContain('stats');
});

it('counts the public listings of each category within every budget', function (): void {
    $flats = PropertyCategory::factory()->create();
    $shops = PropertyCategory::factory()->create();
    publicListing(['category_id' => $flats->id, 'monthly_rent' => 8000]);
    publicListing(['category_id' => $flats->id, 'monthly_rent' => 8001]);
    publicListing(['category_id' => $shops->id, 'monthly_rent' => 100000]);
    publicListing(['category_id' => $shops->id, 'monthly_rent' => 900000]);
    Property::factory()->pending()->create(['category_id' => $flats->id, 'monthly_rent' => 3000]);

    $response = $this->get('/');
    $budget = $response->inertiaProps('budget');
    $counts = array_column($budget['categories'], 'counts', 'slug');
    $at = fn (string $slug, int $rent): int => $counts[$slug][array_search($rent, $budget['stops'], true)];

    expect($budget['stops'][$budget['start']])->toBe(20000)
        ->and(max($budget['stops']))->toBe(100000)
        ->and([$at($flats->slug, 5000), $at($flats->slug, 8000), $at($flats->slug, 10000)])->toBe([0, 1, 2])
        ->and([$at($shops->slug, 75000), $at($shops->slug, 100000)])->toBe([0, 1])
        ->and(listedIds($this->get("/properties?category={$flats->slug}&max_rent=8000")))->toHaveCount($at($flats->slug, 8000));
});

it('leaves out the budget section when nothing is within the highest budget', function (): void {
    publicListing(['monthly_rent' => 500000]);

    $response = $this->get('/');

    expect($response->inertiaProps('budget'))->toBeNull()
        ->and(array_column($response->inertiaProps('sections'), 'key'))->not->toContain('budget');
});

it('puts the built-in sections on the other public pages', function (): void {
    $listing = publicListing();
    $keys = fn (string $url): array => array_column($this->get($url)->assertOk()->inertiaProps('extra.sections') ?? [], 'key');

    expect($keys('/how-it-works'))->toBe(['approval'])
        ->and($keys('/en/safety'))->toBe(['visit'])
        ->and($keys(PropertyUrl::url($listing, false)))->toBe(['visit'])
        ->and($keys('/terms'))->toBe([])
        ->and($keys('/about'))->toBe(['story', 'stats']);
});
