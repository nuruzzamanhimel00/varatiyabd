<?php

use App\Enums\PropertyStatus;
use App\Notifications\PropertyExpiredNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Properties\PropertyFixtures;

beforeEach(function (): void {
    Notification::fake();
    $this->owner = PropertyFixtures::seller();
});

it('expires only overdue approved listings', function (): void {
    $overdue = PropertyFixtures::listing($this->owner, 'lapsed', images: 1);
    $live = PropertyFixtures::listing($this->owner, 'approved', images: 1);
    $rented = PropertyFixtures::listing($this->owner, 'rented', images: 1, attributes: ['expires_at' => now()->subDay()]);
    $draft = PropertyFixtures::listing($this->owner, 'draft');

    $this->artisan('properties:expire')->expectsOutput('Expired 1 listing(s).')->assertSuccessful();

    expect($overdue->fresh()->status)->toBe(PropertyStatus::Expired)
        ->and($live->fresh()->status)->toBe(PropertyStatus::Approved)
        ->and($rented->fresh()->status)->toBe(PropertyStatus::Rented)
        ->and($draft->fresh()->status)->toBe(PropertyStatus::Draft);
    Notification::assertSentToTimes($this->owner, PropertyExpiredNotification::class, 1);
    expect($overdue->statusHistories()->where('to_status', 'expired')->count())->toBe(1);
});

it('is idempotent', function (): void {
    PropertyFixtures::listing($this->owner, 'lapsed', images: 1);

    $this->artisan('properties:expire')->assertSuccessful();
    $this->artisan('properties:expire')->expectsOutput('Expired 0 listing(s).')->assertSuccessful();

    Notification::assertSentToTimes($this->owner, PropertyExpiredNotification::class, 1);
});

it('is scheduled daily', function (): void {
    $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command, 'properties:expire'));

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('0 0 * * *');
});
