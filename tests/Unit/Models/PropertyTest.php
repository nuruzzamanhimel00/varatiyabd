<?php

use App\Enums\Furnishing;
use App\Enums\PropertyStatus;
use App\Enums\UserStatus;
use App\Models\Area;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyReport;
use App\Models\PropertyStatusHistory;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('returns only approved, unexpired listings of approved owners', function () {
    $visible = Property::factory()->approved()->create();
    $visibleWithoutExpiry = Property::factory()->approved()->create(['expires_at' => null]);

    Property::factory()->draft()->create();
    Property::factory()->pending()->create();
    Property::factory()->rejected()->create();
    Property::factory()->rented()->create();
    Property::factory()->expired()->create();
    Property::factory()->lapsed()->create();
    Property::factory()->approved()->create()->delete();
    Property::factory()->approved()->for(User::factory()->suspended()->seller(), 'owner')->create();
    Property::factory()->approved()->for(User::factory()->blocked()->seller(), 'owner')->create();
    Property::factory()->approved()->for(User::factory()->pending()->seller(), 'owner')->create();
    Property::factory()->approved()->for(User::factory()->rejected()->seller(), 'owner')->create();

    $ids = Property::query()->publiclyVisible()->pluck('id')->all();

    expect($ids)->toEqualCanonicalizing([$visible->id, $visibleWithoutExpiry->id]);
});

it('stops listing a property once its owner is suspended', function () {
    $property = Property::factory()->approved()->create();

    expect(Property::query()->publiclyVisible()->count())->toBe(1);

    $property->owner->forceFill(['status' => UserStatus::Suspended])->save();

    expect(Property::query()->publiclyVisible()->count())->toBe(0);
});

it('filters listings to a map bounding box', function () {
    $inside = Property::factory()->nearDhaka()->create(['latitude' => 23.80, 'longitude' => 90.40]);
    Property::factory()->create(['latitude' => 22.35, 'longitude' => 91.78]);
    Property::factory()->create(['latitude' => null, 'longitude' => null]);

    $found = Property::query()->withinBounds(23.7, 23.9, 90.3, 90.5)->get();

    expect($found)->toHaveCount(1)->and($found->first()->is($inside))->toBeTrue();
});

it('places nearDhaka listings around central Dhaka', function () {
    $property = Property::factory()->nearDhaka()->create();

    expect($property->latitude)->toBeBetween(23.72, 23.90)
        ->and($property->longitude)->toBeBetween(90.33, 90.49);
});

it('detects expired listings', function () {
    expect(Property::factory()->lapsed()->create()->isExpired())->toBeTrue()
        ->and(Property::factory()->approved()->create()->isExpired())->toBeFalse()
        ->and(Property::factory()->draft()->create()->isExpired())->toBeFalse();
});

it('casts enums, money, booleans and coordinates', function () {
    $property = Property::factory()->approved()->create(['monthly_rent' => 18000, 'furnishing' => Furnishing::Furnished]);
    $property = Property::query()->findOrFail($property->id);

    expect($property->status)->toBe(PropertyStatus::Approved)
        ->and($property->furnishing)->toBe(Furnishing::Furnished)
        ->and($property->monthly_rent)->toBeInt()->toBe(18000)
        ->and($property->show_phone)->toBeTrue()
        ->and($property->latitude)->toBeFloat()
        ->and($property->expires_at)->not->toBeNull();
});

it('defaults a new listing to a monthly draft with no views', function () {
    $property = new Property;

    expect($property->status)->toBe(PropertyStatus::Draft)
        ->and($property->rent_type)->toBe('monthly')
        ->and($property->views_count)->toBe(0);
});

it('does not mass assign lifecycle fields', function () {
    $property = Property::factory()->create();

    $property->fill([
        'status' => 'approved',
        'approved_by' => 1,
        'expires_at' => now()->addYear(),
        'views_count' => 500,
        'user_id' => 99,
    ]);

    expect($property->status)->toBe(PropertyStatus::Draft)
        ->and($property->views_count)->toBe(0)
        ->and($property->expires_at)->toBeNull()
        ->and($property->user_id)->not->toBe(99);
});

it('wires property relationships', function () {
    $property = Property::factory()->approved()->withImages(3)->create();
    Inquiry::factory()->for($property)->create();
    PropertyReport::factory()->for($property)->create();
    PropertyView::factory()->for($property)->create();
    PropertyStatusHistory::factory()->for($property)->create();

    $property->refresh();

    expect($property->owner)->toBeInstanceOf(User::class)
        ->and($property->approver)->toBeInstanceOf(User::class)
        ->and($property->category)->not->toBeNull()
        ->and($property->division->is($property->district->division))->toBeTrue()
        ->and($property->area)->toBeInstanceOf(Area::class)
        ->and($property->images)->toHaveCount(3)
        ->and($property->coverImage)->toBeInstanceOf(PropertyImage::class)
        ->and($property->coverImage->sort_order)->toBe(0)
        ->and($property->inquiries)->toHaveCount(1)
        ->and($property->reports)->toHaveCount(1)
        ->and($property->views)->toHaveCount(1)
        ->and($property->statusHistories)->toHaveCount(1);
});

it('soft deletes properties and keeps their history', function () {
    $property = Property::factory()->create();

    $property->delete();

    expect(Property::query()->count())->toBe(0)
        ->and(Property::withTrashed()->count())->toBe(1);
});

it('builds consistent location chains for generated properties', function () {
    $property = Property::factory()->create();

    expect($property->district->division_id)->toBe($property->division_id)
        ->and($property->area->upazila_id)->toBe($property->upazila_id)
        ->and($property->upazila->district_id)->toBe($property->district_id);
});
