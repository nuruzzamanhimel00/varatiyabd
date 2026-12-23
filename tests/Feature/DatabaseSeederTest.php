<?php

use App\Enums\ReviewStatus;
use App\Models\CmsPage;
use App\Models\District;
use App\Models\Place;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Review;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    config(['varatiya.demo.max_images_per_listing' => 1]);
});

it('seeds reference data and a full demo site with one command, idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);

    $counts = fn (): array => [User::count(), Property::count(), CmsPage::count(), Review::count(), Place::count()];
    $before = $counts();

    expect(District::query()->count())->toBe(64)
        ->and(PropertyCategory::query()->count())->toBeGreaterThan(0)
        ->and(Place::query()->count())->toBeGreaterThan(0)
        ->and(Property::query()->count())->toBeGreaterThanOrEqual(38);

    // Every demo account signs in with 12345678 and has a profile picture on disk.
    $demoUsers = User::query()->where('email', 'like', '%@varatiyabd.test')->get();

    expect($demoUsers)->not->toBeEmpty()
        ->and($demoUsers->every(fn (User $user): bool => Hash::check('12345678', $user->password)))->toBeTrue()
        ->and($demoUsers->whereNull('avatar_path'))->toBeEmpty();

    $demoUsers->each(fn (User $user) => Storage::disk('public')->assertExists($user->avatar_path));

    // Information pages and reviews exist, and the reviews module is switched on so they show.
    expect(CmsPage::query()->where('status', 'published')->count())->toBeGreaterThanOrEqual(2)
        ->and(Review::query()->where('status', ReviewStatus::Approved)->count())->toBeGreaterThanOrEqual(5)
        ->and(Review::query()->where('status', ReviewStatus::Pending)->count())->toBeGreaterThanOrEqual(1)
        ->and(app(Settings::class)->bool('reviews', 'enabled'))->toBeTrue();

    // A database seeded earlier with the old demo password is brought to 12345678; nothing else changes.
    $seller = User::query()->where('email', 'rafiqul@varatiyabd.test')->firstOrFail();
    $seller->forceFill(['password' => Hash::make('password')])->save();

    $this->seed(DatabaseSeeder::class);

    expect(Hash::check('12345678', $seller->fresh()->password))->toBeTrue()
        ->and($counts())->toBe($before);
});

it('seeds only reference data in production, with no accounts', function (): void {
    app()->detectEnvironment(fn () => 'production');

    app(DatabaseSeeder::class)->__invoke();

    expect(District::query()->count())->toBe(64)
        ->and(User::query()->count())->toBe(0)
        ->and(Property::query()->count())->toBe(0);
});
