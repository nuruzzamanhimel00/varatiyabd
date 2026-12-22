<?php

use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Services\ReferenceData;
use Illuminate\Support\Facades\Route;

it('lists active divisions as bilingual rows, no login needed', function (): void {
    $dhaka = Division::factory()->create(['name_bn' => 'ঢাকা', 'name_en' => 'Dhaka', 'slug' => 'dhaka', 'sort_order' => 1]);
    Division::factory()->inactive()->create();

    $this->getJson('/reference/divisions')
        ->assertOk()
        ->assertExactJson(['data' => [['id' => $dhaka->id, 'slug' => 'dhaka', 'name_bn' => 'ঢাকা', 'name_en' => 'Dhaka']]]);
});

it('lists the districts of a division', function (): void {
    $division = Division::factory()->create();
    $district = District::factory()->create(['division_id' => $division->id, 'sort_order' => 1]);
    District::factory()->inactive()->create(['division_id' => $division->id]);
    District::factory()->create();

    $this->getJson("/reference/districts?division_id={$division->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $district->id)
        ->assertJsonStructure(['data' => [['id', 'slug', 'name_bn', 'name_en']]]);
});

it('lists cities and upazilas of a district and areas of an upazila', function (): void {
    $district = District::factory()->create();
    $city = City::factory()->create(['district_id' => $district->id]);
    $upazila = Upazila::factory()->create(['district_id' => $district->id, 'city_id' => $city->id]);
    $area = Area::factory()->create(['upazila_id' => $upazila->id]);
    City::factory()->create();

    $this->getJson("/reference/cities?district_id={$district->id}")->assertJsonPath('data.0.id', $city->id)->assertJsonCount(1, 'data');
    $this->getJson("/reference/upazilas?district_id={$district->id}")->assertJsonPath('data.0.id', $upazila->id)->assertJsonCount(1, 'data');
    $this->getJson("/reference/areas?upazila_id={$upazila->id}")->assertJsonPath('data.0.id', $area->id)->assertJsonCount(1, 'data');
});

it('returns active categories with subcategories and attribute definitions', function (): void {
    $category = PropertyCategory::factory()->create();
    PropertyCategory::factory()->inactive()->create();
    PropertySubcategory::factory()->create(['category_id' => $category->id]);
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'type' => 'select', 'options' => [['value' => 'a', 'label_bn' => 'ক', 'label_en' => 'A']]]);

    $this->getJson('/reference/categories')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [[
            'id', 'slug', 'icon', 'name_bn', 'name_en',
            'subcategories' => [['id', 'category_id', 'slug', 'name_bn', 'name_en']],
            'attributes' => [['id', 'key', 'label_bn', 'label_en', 'type', 'options', 'is_required', 'is_filterable']],
        ]]]);
});

it('returns an empty list for a well-formed id that matches nothing', function (): void {
    $this->getJson('/reference/districts?division_id=999999')->assertOk()->assertExactJson(['data' => []]);
    $this->getJson('/reference/cities?district_id=999999')->assertOk()->assertExactJson(['data' => []]);
    $this->getJson('/reference/upazilas?district_id=999999')->assertOk()->assertExactJson(['data' => []]);
    $this->getJson('/reference/areas?upazila_id=999999')->assertOk()->assertExactJson(['data' => []]);
});

it('answers 422 with a JSON error for missing or garbage ids', function (): void {
    $routes = [
        'districts' => 'division_id',
        'cities' => 'district_id',
        'upazilas' => 'district_id',
        'areas' => 'upazila_id',
    ];

    foreach ($routes as $path => $parameter) {
        $this->getJson("/reference/{$path}")->assertStatus(422)->assertJsonStructure(['message', 'errors' => [$parameter]]);

        foreach (['abc', '0', '-3', '1.5', '1;DROP TABLE', '99999999999999999999'] as $garbage) {
            $this->getJson("/reference/{$path}?{$parameter}=".urlencode($garbage))->assertStatus(422);
        }

        $this->getJson("/reference/{$path}?{$parameter}[]=1")->assertStatus(422);
    }
});

it('answers 422 as JSON even without an Accept header', function (): void {
    $this->get('/reference/districts?division_id=abc')
        ->assertStatus(422)
        ->assertHeader('content-type', 'application/json')
        ->assertJsonStructure(['message', 'errors']);
});

it('is served from ReferenceData and shows new data after forget()', function (): void {
    $division = Division::factory()->create();
    District::factory()->create(['division_id' => $division->id]);

    $this->getJson("/reference/districts?division_id={$division->id}")->assertJsonCount(1, 'data');

    District::factory()->create(['division_id' => $division->id]);
    $this->getJson("/reference/districts?division_id={$division->id}")->assertJsonCount(1, 'data');

    app(ReferenceData::class)->forget();
    $this->getJson("/reference/districts?division_id={$division->id}")->assertJsonCount(2, 'data');
});

it('also answers under the English prefix', function (): void {
    $division = Division::factory()->create();

    $this->getJson('/en/reference/divisions')->assertOk()->assertJsonPath('data.0.id', $division->id);
    expect(Route::has('en.reference.districts'))->toBeTrue()->and(Route::has('reference.districts'))->toBeTrue();
});

it('is public, throttled at 60 requests a minute, and only reachable with GET', function (): void {
    foreach (['divisions', 'districts', 'cities', 'upazilas', 'areas', 'categories'] as $name) {
        $route = Route::getRoutes()->getByName("reference.{$name}");

        expect($route)->not->toBeNull()
            ->and($route->gatherMiddleware())->toContain('throttle:60,1,reference')
            ->and($route->gatherMiddleware())->not->toContain('auth')
            ->and($route->methods())->toBe(['GET', 'HEAD']);
    }

    $this->postJson('/reference/divisions')->assertStatus(405);
});

it('returns 429 after the throttle limit', function (): void {
    for ($attempt = 0; $attempt < 60; $attempt++) {
        $this->getJson('/reference/divisions')->assertOk();
    }

    $this->getJson('/reference/divisions')->assertStatus(429);
});
