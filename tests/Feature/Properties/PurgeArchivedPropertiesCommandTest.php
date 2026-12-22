<?php

use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Storage::fake('public');
    $this->owner = PropertyFixtures::seller();
});

/**
 * An owner-deleted listing with real files on the fake disk.
 */
function archivedListing(mixed $owner, string $deletedAgo = '100 days'): Property
{
    $property = PropertyFixtures::listing($owner, 'draft', attributes: ['status' => 'archived', 'deleted_at' => now()->sub($deletedAgo)]);
    $image = PropertyImage::factory()->for($property)->create([
        'path' => "properties/{$property->id}/main.webp",
        'thumb_path' => "properties/{$property->id}/thumbs/main.webp",
    ]);
    Storage::disk('public')->put($image->path, 'main');
    Storage::disk('public')->put($image->thumb_path, 'thumb');

    return $property;
}

it('purges archived listings past the retention together with their files', function (): void {
    $old = archivedListing($this->owner, '100 days');
    $oldImage = $old->images()->withoutGlobalScopes()->firstOrFail();

    $this->artisan('properties:purge-archived')->expectsOutput('Purged 1 archived listing(s).')->assertSuccessful();

    expect(Property::withTrashed()->find($old->id))->toBeNull()
        ->and(PropertyImage::find($oldImage->id))->toBeNull();
    Storage::disk('public')->assertMissing([$oldImage->path, $oldImage->thumb_path]);
    expect(Storage::disk('public')->directories('properties'))->toBe([])
        ->and(ActivityLog::where('action', 'property.purged')->count())->toBe(1);
});

it('keeps recent, live and unarchived listings and their files', function (): void {
    $recent = archivedListing($this->owner, '10 days');
    $live = PropertyFixtures::listing($this->owner, 'approved', images: 1);
    $trashedDraft = PropertyFixtures::listing($this->owner, 'draft', attributes: ['deleted_at' => now()->subDays(200)]);
    $adminArchived = PropertyFixtures::listing($this->owner, 'draft', attributes: ['status' => 'archived']);
    Storage::disk('public')->put("properties/{$recent->id}/keep.webp", 'x');

    $this->artisan('properties:purge-archived')->expectsOutput('Purged 0 archived listing(s).')->assertSuccessful();

    expect(Property::withTrashed()->whereKey([$recent->id, $live->id, $trashedDraft->id, $adminArchived->id])->count())->toBe(4);
    Storage::disk('public')->assertExists("properties/{$recent->id}/keep.webp");
});

it('honours the --days option and the configured default', function (): void {
    $property = archivedListing($this->owner, '20 days');

    $this->artisan('properties:purge-archived')->expectsOutput('Purged 0 archived listing(s).');
    expect(config('varatiya.listing.archive_retention_days'))->toBe(90);

    $this->artisan('properties:purge-archived --days=15')->expectsOutput('Purged 1 archived listing(s).');
    expect(Property::withTrashed()->find($property->id))->toBeNull();

    config(['varatiya.listing.archive_retention_days' => 5]);
    $second = archivedListing($this->owner, '6 days');
    $this->artisan('properties:purge-archived')->expectsOutput('Purged 1 archived listing(s).');
    expect(Property::withTrashed()->find($second->id))->toBeNull();
});

it('refuses a retention below one day', function (): void {
    $property = archivedListing($this->owner);

    $this->artisan('properties:purge-archived --days=0')->assertExitCode(2);

    expect(Property::withTrashed()->find($property->id))->not->toBeNull();
});

it('is idempotent', function (): void {
    archivedListing($this->owner);

    $this->artisan('properties:purge-archived')->expectsOutput('Purged 1 archived listing(s).');
    $this->artisan('properties:purge-archived')->expectsOutput('Purged 0 archived listing(s).')->assertSuccessful();
});

it('removes the photos of any force-deleted listing', function (): void {
    $property = archivedListing($this->owner, '1 day');
    $path = $property->images()->firstOrFail()->path;

    $property->forceDelete();

    Storage::disk('public')->assertMissing($path);
});

it('does not touch files when a listing is only soft-deleted', function (): void {
    $property = archivedListing($this->owner, '1 day');
    $path = $property->images()->firstOrFail()->path;
    $property->restore();

    $property->delete();

    Storage::disk('public')->assertExists($path);
});

it('is scheduled daily', function (): void {
    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command, 'properties:purge-archived'));

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('0 0 * * *');
});
