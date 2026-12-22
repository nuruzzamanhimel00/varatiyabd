<?php

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('wires the location hierarchy', function () {
    $division = Division::factory()->create();
    $district = District::factory()->for($division)->create();
    $city = City::factory()->for($district)->create();
    $upazila = Upazila::factory()->for($district)->create(['city_id' => $city->id]);
    $area = Area::factory()->for($upazila)->create(['city_id' => $city->id]);

    expect($division->districts->first()->is($district))->toBeTrue()
        ->and($district->cities->first()->is($city))->toBeTrue()
        ->and($district->upazilas->first()->is($upazila))->toBeTrue()
        ->and($upazila->city->is($city))->toBeTrue()
        ->and($upazila->areas->first()->is($area))->toBeTrue()
        ->and($area->city->is($city))->toBeTrue()
        ->and($area->upazila->is($upazila))->toBeTrue()
        ->and($city->latitude)->toBeFloat();
});

it('filters active reference rows and orders them', function () {
    Division::factory()->create(['name_en' => 'B', 'sort_order' => 2]);
    Division::factory()->create(['name_en' => 'A', 'sort_order' => 1]);
    Division::factory()->inactive()->create();

    expect(Division::query()->active()->ordered()->pluck('name_en')->all())->toBe(['A', 'B']);
});

it('wires categories, subcategories and attribute definitions', function () {
    $category = PropertyCategory::factory()->create();
    $subcategory = PropertySubcategory::factory()->for($category, 'category')->create();
    $definition = PropertyAttributeDefinition::factory()->select(['east', 'west'])->for($category, 'category')->create();
    $value = PropertyAttribute::factory()->create(['definition_id' => $definition->id, 'value' => 'east']);

    expect($category->subcategories->first()->is($subcategory))->toBeTrue()
        ->and($subcategory->category->is($category))->toBeTrue()
        ->and($category->attributeDefinitions->first()->is($definition))->toBeTrue()
        ->and($definition->options)->toBe(['east', 'west'])
        ->and($definition->values->first()->is($value))->toBeTrue()
        ->and($value->definition->is($definition))->toBeTrue();
});

it('supports attribute definitions that apply to every category', function () {
    $definition = PropertyAttributeDefinition::factory()->global()->create();

    expect($definition->category_id)->toBeNull()->and($definition->category)->toBeNull();
});

it('stores activity logs with a polymorphic subject and json properties', function () {
    $subject = User::factory()->create();

    $log = ActivityLog::factory()->create([
        'subject_type' => $subject->getMorphClass(),
        'subject_id' => $subject->id,
        'properties' => ['from' => 'pending', 'to' => 'approved'],
    ])->refresh();

    expect($log->subject->is($subject))->toBeTrue()
        ->and($log->properties)->toEqualCanonicalizing(['from' => 'pending', 'to' => 'approved'])
        ->and($log->created_at)->not->toBeNull();
});
