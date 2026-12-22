<?php

use App\Enums\UserRole;
use App\Models\Area;
use App\Models\City;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyReport;
use App\Models\PropertyStatusHistory;
use App\Models\PropertySubcategory;
use App\Models\PropertyView;
use App\Models\Upazila;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

it('enforces unique user phone numbers', function () {
    User::factory()->create(['phone' => '01712345678']);

    expect(fn () => User::factory()->create(['phone' => '01712345678']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows many users without a phone number', function () {
    User::factory()->count(2)->create(['phone' => null]);

    expect(User::query()->whereNull('phone')->count())->toBe(2);
});

it('defaults new users to pending status and the bn locale in the database', function () {
    $id = User::query()->insertGetId([
        'name' => 'Raw',
        'email' => 'raw@example.test',
        'password' => 'x',
    ]);

    $row = DB::table('users')->find($id);

    expect($row->status)->toBe('pending')->and($row->locale)->toBe('bn');
});

it('allows one role assignment per user and role', function () {
    $user = User::factory()->create();
    UserRoleAssignment::query()->create(['user_id' => $user->id, 'role' => UserRole::Seller]);
    UserRoleAssignment::query()->create(['user_id' => $user->id, 'role' => UserRole::Buyer]);

    expect(fn () => UserRoleAssignment::query()->create(['user_id' => $user->id, 'role' => UserRole::Seller]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('deletes role assignments with their user', function () {
    $user = User::factory()->seller()->create();

    $user->delete();

    expect(UserRoleAssignment::query()->count())->toBe(0);
});

it('enforces unique slugs', function () {
    $category = PropertyCategory::factory()->create();
    $subcategory = PropertySubcategory::factory()->for($category, 'category')->create();
    $property = Property::factory()->create();

    expect(fn () => PropertyCategory::factory()->create(['slug' => $category->slug]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => PropertySubcategory::factory()->for($category, 'category')->create(['slug' => $subcategory->slug]))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Property::factory()->create(['slug' => $property->slug]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('scopes location slugs to their parent', function () {
    $upazila = Upazila::factory()->create();
    $area = Area::factory()->for($upazila)->create();
    $otherUpazila = Upazila::factory()->create();

    expect(fn () => Area::factory()->for($upazila)->create(['slug' => $area->slug]))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(Area::factory()->for($otherUpazila)->create(['slug' => $area->slug]))->toBeInstanceOf(Area::class);
});

it('enforces unique attribute definition keys per category', function () {
    $definition = PropertyAttributeDefinition::factory()->create();

    expect(fn () => PropertyAttributeDefinition::factory()->create([
        'category_id' => $definition->category_id,
        'key' => $definition->key,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('enforces one value per property and attribute definition', function () {
    $attribute = PropertyAttribute::factory()->create();

    expect(fn () => PropertyAttribute::factory()->create([
        'property_id' => $attribute->property_id,
        'definition_id' => $attribute->definition_id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('enforces a single favourite per user and property', function () {
    $favourite = Favourite::factory()->create();

    expect(fn () => Favourite::factory()->create([
        'user_id' => $favourite->user_id,
        'property_id' => $favourite->property_id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('rejects rows pointing at missing parents', function () {
    expect(fn () => Favourite::query()->create(['user_id' => 999, 'property_id' => 999]))
        ->toThrow(QueryException::class)
        ->and(fn () => Inquiry::factory()->create(['property_id' => 999, 'seller_id' => 999, 'buyer_id' => 999]))
        ->toThrow(QueryException::class);
});

it('removes dependent rows when a property is force deleted', function () {
    $property = Property::factory()->approved()->withImages(2)->create();
    PropertyView::factory()->for($property)->create();
    PropertyStatusHistory::factory()->for($property)->create();
    Favourite::factory()->for($property)->create();
    Inquiry::factory()->for($property)->create();
    PropertyReport::factory()->for($property)->create();
    PropertyAttribute::factory()->for($property)->create();

    $property->forceDelete();

    foreach ([PropertyImage::class, PropertyView::class, PropertyStatusHistory::class, Favourite::class, Inquiry::class, PropertyReport::class, PropertyAttribute::class] as $model) {
        expect($model::query()->count())->toBe(0, $model);
    }
});

it('keeps history rows when the acting user is deleted', function () {
    $admin = User::factory()->admin()->create();
    $history = PropertyStatusHistory::factory()->create(['changed_by' => $admin->id]);

    $admin->delete();

    expect($history->fresh()->changed_by)->toBeNull();
});

it('refuses to delete a user who still owns properties', function () {
    $property = Property::factory()->create();

    expect(fn () => $property->owner->delete())->toThrow(QueryException::class);
});

it('refuses to delete reference rows that are in use', function () {
    $property = Property::factory()->create();

    expect(fn () => $property->category->delete())->toThrow(QueryException::class)
        ->and(fn () => $property->district->delete())->toThrow(QueryException::class);
});

it('detaches a city from upazilas and areas instead of deleting them', function () {
    $city = City::factory()->create();
    $upazila = Upazila::factory()->create(['district_id' => $city->district_id, 'city_id' => $city->id]);

    $city->delete();

    expect($upazila->fresh()->city_id)->toBeNull();
});
