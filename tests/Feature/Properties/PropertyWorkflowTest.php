<?php

use App\Enums\PropertyStatus;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use App\Models\User;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Services\PropertyWorkflow;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->workflow = app(PropertyWorkflow::class);
    $this->owner = PropertyFixtures::seller();
    $this->admin = PropertyFixtures::admin();
});

it('creates a draft with an english slug and writes history and audit rows', function (): void {
    $property = $this->workflow->create($this->owner, PropertyFixtures::payload());

    expect($property->status)->toBe(PropertyStatus::Draft)
        ->and($property->user_id)->toBe($this->owner->id)
        ->and($property->slug)->toBe('3-bed-flat-in-dhanmondi')
        ->and($property->statusHistories()->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'property.created')->count())->toBe(1);
});

it('falls back to category and place for bangla titles and keeps slugs unique', function (): void {
    $payload = PropertyFixtures::payload(['title' => 'ধানমন্ডিতে ৩ রুমের ফ্ল্যাট']);
    $first = $this->workflow->create($this->owner, $payload);
    $second = $this->workflow->create($this->owner, $payload);

    $upazila = Upazila::query()->findOrFail($payload['upazila_id']);

    expect($first->slug)->toBe("flat-{$upazila->slug}")
        ->and($second->slug)->not->toBe($first->slug)
        ->and($second->slug)->toStartWith("flat-{$upazila->slug}-");
});

it('walks the happy path with side effects', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'draft', images: 2);

    $this->workflow->submit($property, $this->owner);
    expect($property->fresh()->status)->toBe(PropertyStatus::Pending);

    $this->workflow->approve($property->fresh(), $this->admin);
    $property = $property->fresh();

    expect($property->status)->toBe(PropertyStatus::Approved)
        ->and($property->approved_by)->toBe($this->admin->id)
        ->and($property->published_at)->not->toBeNull()
        ->and($property->expires_at->isSameDay(now()->addDays(60)))->toBeTrue()
        ->and($property->statusHistories()->pluck('to_status')->map->value->all())
        ->toBe(['pending', 'approved'])
        ->and(ActivityLog::query()->whereIn('action', ['property.submitted', 'property.approved'])->count())->toBe(2);

    Notification::assertSentTo($this->owner, PropertyApprovedNotification::class, fn ($n) => $n->type() === 'property.approved');
});

it('rejects with a reason and requests changes with a message', function (): void {
    $rejected = PropertyFixtures::listing($this->owner, 'pending', images: 1);
    $this->workflow->reject($rejected, $this->admin, 'Photos are blurry.');

    expect($rejected->fresh()->status)->toBe(PropertyStatus::Rejected)
        ->and($rejected->fresh()->rejection_reason)->toBe('Photos are blurry.');
    Notification::assertSentTo($this->owner, PropertyRejectedNotification::class);

    $changes = PropertyFixtures::listing($this->owner, 'pending', images: 1);
    $this->workflow->requestChanges($changes, $this->admin, 'Add the floor number.');

    expect($changes->fresh()->status)->toBe(PropertyStatus::ChangesRequested);
    Notification::assertSentTo($this->owner, PropertyChangesRequestedNotification::class);
});

it('clears the previous reason when resubmitted', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'rejected', images: 1, attributes: ['rejection_reason' => 'Bad photos']);

    $this->workflow->submit($property, $this->owner);

    expect($property->fresh()->rejection_reason)->toBeNull();
});

it('enforces the status transition table', function (PropertyStatus $from, PropertyStatus $to): void {
    $property = PropertyFixtures::listing($this->owner, 'draft', images: 1, attributes: ['status' => $from]);
    $legal = $from->canTransitionTo($to);

    $call = fn () => (new ReflectionMethod($this->workflow, 'transition'))
        ->invoke($this->workflow, $property, $to, $this->admin, 'test');

    if ($legal) {
        $call();
        expect($property->fresh()->status)->toBe($to);
    } else {
        expect($call)->toThrow(ValidationException::class);
        expect($property->fresh()->status)->toBe($from)
            ->and($property->statusHistories()->count())->toBe(0);
    }
})->with(function (): Generator {
    foreach (PropertyStatus::cases() as $from) {
        foreach (PropertyStatus::cases() as $to) {
            yield "{$from->value} to {$to->value}" => [$from, $to];
        }
    }
});

it('refuses illegal public actions', function (): void {
    $draft = PropertyFixtures::listing($this->owner, 'draft', images: 1);

    expect(fn () => $this->workflow->approve($draft, $this->admin))->toThrow(ValidationException::class)
        ->and(fn () => $this->workflow->markRented($draft, $this->owner))->toThrow(ValidationException::class);
});

it('blocks submission without photos, cover or location', function (): void {
    $noImages = PropertyFixtures::listing($this->owner, 'draft');
    expect($this->workflow->submissionBlockers($noImages))->toHaveKey('blockers.images');

    $noCover = PropertyFixtures::listing($this->owner, 'draft', images: 1);
    $noCover->images()->update(['is_cover' => false]);
    expect($this->workflow->submissionBlockers($noCover))->toHaveKey('blockers.cover');

    $noLocation = PropertyFixtures::listing($this->owner, 'draft', images: 1, attributes: ['latitude' => null, 'longitude' => null]);
    expect($this->workflow->submissionBlockers($noLocation))->toHaveKey('blockers.location');

    expect(fn () => $this->workflow->submit($noImages, $this->owner))->toThrow(ValidationException::class)
        ->and($noImages->fresh()->status)->toBe(PropertyStatus::Draft);
});

it('requires category attributes marked required before submission', function (): void {
    $category = PropertyCategory::factory()->create();
    PropertyAttributeDefinition::factory()->create(['category_id' => $category->id, 'is_required' => true, 'type' => 'number']);
    $property = PropertyFixtures::listing($this->owner, 'draft', images: 1, attributes: ['category_id' => $category->id]);

    expect($this->workflow->submissionBlockers($property))->toHaveKey('blockers.attributes');
});

it('does not approve without images or for an unapproved owner', function (): void {
    $noImages = PropertyFixtures::listing($this->owner, 'pending');
    expect(fn () => $this->workflow->approve($noImages, $this->admin))->toThrow(ValidationException::class);

    $suspended = User::factory()->suspended()->seller()->create();
    $listing = PropertyFixtures::listing($suspended, 'pending', images: 1);
    expect(fn () => $this->workflow->approve($listing, $this->admin))->toThrow(ValidationException::class)
        ->and($listing->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('moves rented and unavailable listings back to approved', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);

    $this->workflow->markRented($property, $this->owner);
    expect($property->fresh()->status)->toBe(PropertyStatus::Rented)
        ->and($property->fresh()->rented_at)->not->toBeNull();

    $this->workflow->reactivate($property->fresh(), $this->owner);
    expect($property->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($property->fresh()->rented_at)->toBeNull();

    $this->workflow->markUnavailable($property->fresh(), $this->owner);
    expect($property->fresh()->status)->toBe(PropertyStatus::Unavailable);
});

it('extends the expiry of a lapsed listing when reactivated', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'rented', images: 1, attributes: ['expires_at' => now()->subDay()]);

    $this->workflow->reactivate($property, $this->owner);

    expect($property->fresh()->expires_at->isFuture())->toBeTrue();
});

it('renews approved listings in place and sends expired ones back to review', function (): void {
    $approved = PropertyFixtures::listing($this->owner, 'approved', images: 1, attributes: ['expires_at' => now()->addDays(2)]);
    $this->workflow->renew($approved, $this->owner);

    expect($approved->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($approved->fresh()->expires_at->isSameDay(now()->addDays(60)))->toBeTrue();

    $expired = PropertyFixtures::listing($this->owner, 'expired', images: 1);
    $this->workflow->renew($expired, $this->owner);

    expect($expired->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('expires a listing and notifies the owner', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'lapsed', images: 1);

    $this->workflow->expire($property);

    expect($property->fresh()->status)->toBe(PropertyStatus::Expired)
        ->and($property->statusHistories()->latest('id')->first()->changed_by)->toBeNull();
    Notification::assertSentTo($this->owner, PropertyExpiredNotification::class);
});

it('archives with and without hiding the listing', function (): void {
    $plain = PropertyFixtures::listing($this->owner, 'draft');
    $this->workflow->archive($plain, $this->admin);
    expect($plain->fresh()->status)->toBe(PropertyStatus::Archived)->and($plain->fresh()->trashed())->toBeFalse();

    $hidden = PropertyFixtures::listing($this->owner, 'draft');
    $this->workflow->archive($hidden, $this->owner, softDelete: true);
    expect(Property::query()->find($hidden->id))->toBeNull()
        ->and(Property::withTrashed()->find($hidden->id)->status)->toBe(PropertyStatus::Archived);
});

it('stores internal notes in the history only', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'pending', images: 1);

    $this->workflow->addNote($property, $this->admin, 'Owner called, photos incoming.');

    $entry = $property->statusHistories()->latest('id')->first();
    expect($entry->is_internal)->toBeTrue()
        ->and($entry->note)->toBe('Owner called, photos incoming.')
        ->and($property->fresh()->status)->toBe(PropertyStatus::Pending);
});

it('sends an approved listing back to review when a key field changes', function (string $field, mixed $value): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);

    $sent = $this->workflow->applyEdit($property, [$field => $value], [], $this->owner);

    expect($sent)->toBeTrue()
        ->and($property->fresh()->status)->toBe(PropertyStatus::Pending)
        ->and($property->statusHistories()->latest('id')->first()->note)->toContain($field);
})->with([
    'title' => ['title', 'A completely new title'],
    'rent' => ['monthly_rent', 99999],
    'size' => ['size_sqft', 4321],
    'description' => ['description', 'A rewritten description of the home.'],
    'latitude' => ['latitude', 24.5],
    'phone' => ['contact_phone', '01899999999'],
    'address' => ['full_address', 'House 9, Road 2, a new address'],
]);

it('keeps approved listings live for non key edits', function (string $field, mixed $value): void {
    $property = PropertyFixtures::listing($this->owner, 'approved', images: 1);

    expect($this->workflow->applyEdit($property, [$field => $value], [], $this->owner))->toBeFalse()
        ->and($property->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($property->fresh()->{$field})->toEqual($value);
})->with([
    'advance' => ['advance_rent', 123456],
    'bedrooms' => ['bedrooms', 9],
    'parking' => ['has_parking', true],
]);

it('does not let rented listings change key fields', function (): void {
    $property = PropertyFixtures::listing($this->owner, 'rented', images: 1);

    expect(fn () => $this->workflow->applyEdit($property, ['monthly_rent' => 1234], [], $this->owner))
        ->toThrow(ValidationException::class)
        ->and($property->fresh()->monthly_rent)->not->toBe(1234);
});
