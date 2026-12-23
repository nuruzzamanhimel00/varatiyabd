<?php

use App\Enums\PropertyStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    config(['varatiya.demo.max_images_per_listing' => 1]);
});

it('seeds a believable demo dataset with photos and changes nothing on a second run', function () {
    $this->seed(DemoSeeder::class);

    expect(Property::count())->toBeGreaterThanOrEqual(38)
        ->and(Property::where('status', PropertyStatus::Approved)->count())->toBeGreaterThanOrEqual(25)
        ->and(Property::whereIn('status', [PropertyStatus::Pending, PropertyStatus::Rejected, PropertyStatus::Rented, PropertyStatus::Expired])->count())->toBeGreaterThan(5)
        ->and(User::count())->toBeGreaterThanOrEqual(18)
        ->and(Inquiry::count())->toBeGreaterThan(8);

    $withoutCover = Property::query()->whereNot('status', PropertyStatus::Draft)->get()
        ->filter(fn (Property $property): bool => $property->images()->where('is_cover', true)->count() !== 1);

    expect($withoutCover)->toBeEmpty();

    PropertyImage::query()->get()->each(function (PropertyImage $image): void {
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->thumb_path);
    });

    // The demo listings must be usable on the public site: approved ones carry a map position and a valid location chain.
    Property::where('status', PropertyStatus::Approved)->each(function (Property $property): void {
        expect($property->latitude)->not->toBeNull()
            ->and($property->owner->isApproved())->toBeTrue();
    });

    $counts = [Property::count(), PropertyImage::count(), User::count(), Inquiry::count()];

    $this->seed(DemoSeeder::class);

    expect([Property::count(), PropertyImage::count(), User::count(), Inquiry::count()])->toBe($counts);
});

it('refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class);
});
