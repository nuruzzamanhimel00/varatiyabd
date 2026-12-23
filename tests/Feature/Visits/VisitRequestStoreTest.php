<?php

use App\Enums\PropertyStatus;
use App\Enums\UserStatus;
use App\Enums\VisitStatus;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/Helpers.php';

it('lets a signed-in user ask the owner for a visit', function (): void {
    Notification::fake();
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)
        ->postJson(route('visits.store', $property), visitPayload())
        ->assertCreated()
        ->assertJsonPath('status', 'pending');

    $visit = VisitRequest::query()->sole();

    expect($visit->buyer_id)->toBe($buyer->id)
        ->and($visit->seller_id)->toBe($property->user_id)
        ->and($visit->property_id)->toBe($property->id)
        ->and($visit->status)->toBe(VisitStatus::Pending)
        ->and($visit->preferred_date->toDateString())->toBe(visitDate())
        ->and($visit->preferred_time)->toBe('11:00')
        ->and($visit->message)->toBe('I would like to see the flat.')
        ->and($visit->buyer_phone)->toBeNull()
        ->and(ActivityLog::query()->where('action', 'visit.requested')->count())->toBe(1);

    Notification::assertSentTo($property->owner, VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'requested'
        && $notification->actorFirstName === 'Karim'
        && $notification->type() === 'visit.requested');
    Notification::assertNotSentTo($buyer, VisitRequestNotification::class);
});

it('also works as a normal form submit', function (): void {
    $this->actingAs(engagementBuyer())
        ->from('/somewhere')
        ->post(route('visits.store', engagementListing()), visitPayload())
        ->assertRedirect('/somewhere')
        ->assertSessionHas('success');
});

it('requires an approved signed-in user', function (): void {
    $property = engagementListing();

    $this->post(route('visits.store', $property), visitPayload())->assertRedirect('/login');
    $this->actingAs(User::factory()->pending()->create())
        ->post(route('visits.store', $property), visitPayload())
        ->assertRedirect('/account/status');

    expect(VisitRequest::query()->count())->toBe(0);
});

it('does not let owners ask to visit their own listing', function (): void {
    $property = engagementListing();

    $this->actingAs($property->owner)
        ->postJson(route('visits.store', $property), visitPayload())
        ->assertForbidden();

    expect(VisitRequest::query()->count())->toBe(0);
});

it('only accepts requests for publicly visible listings', function (string $state): void {
    $property = Property::factory()->{$state}()->create();

    $this->actingAs(engagementBuyer())
        ->postJson(route('visits.store', $property), visitPayload())
        ->assertNotFound();

    expect(VisitRequest::query()->count())->toBe(0);
})->with(['draft', 'pending', 'rejected', 'rented', 'expired']);

it('treats a listing of a suspended owner as not visible', function (): void {
    $property = engagementListing();
    $property->owner->forceFill(['status' => UserStatus::Suspended])->save();

    $this->actingAs(engagementBuyer())
        ->postJson(route('visits.store', $property), visitPayload())
        ->assertNotFound();
});

it('treats a deleted listing as missing', function (): void {
    $property = engagementListing();
    $property->delete();

    $this->actingAs(engagementBuyer())
        ->postJson(route('visits.store', $property->id), visitPayload())
        ->assertNotFound();
});

it('allows one active request per buyer and listing', function (string $state): void {
    $property = engagementListing();
    $buyer = engagementBuyer();
    VisitRequest::factory()->{$state}()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id]);

    $this->actingAs($buyer)
        ->postJson(route('visits.store', $property), visitPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('preferred_date');

    expect(VisitRequest::query()->count())->toBe(1);
})->with(['accepted', 'rescheduled']);

it('blocks a second pending request but allows others and closed ones', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)->postJson(route('visits.store', $property), visitPayload())->assertCreated();
    $this->actingAs($buyer)->postJson(route('visits.store', $property), visitPayload())->assertUnprocessable();
    $this->actingAs(engagementBuyer())->postJson(route('visits.store', $property), visitPayload())->assertCreated();
    $this->actingAs($buyer)->postJson(route('visits.store', engagementListing()), visitPayload())->assertCreated();

    foreach (['rejected', 'completed', 'cancelled'] as $closed) {
        VisitRequest::query()->where('buyer_id', $buyer->id)->where('property_id', $property->id)
            ->update(['status' => $closed]);

        $this->actingAs($buyer)->postJson(route('visits.store', $property), visitPayload())->assertCreated();
    }
});

it('limits visit requests per hour', function (): void {
    $buyer = engagementBuyer();

    foreach (range(1, 10) as $ignored) {
        $this->actingAs($buyer)->postJson(route('visits.store', engagementListing()), visitPayload())->assertCreated();
    }

    $response = $this->actingAs($buyer)
        ->postJson(route('visits.store', engagementListing()), visitPayload())
        ->assertStatus(429);

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)
        ->and(VisitRequest::query()->count())->toBe(10);

    $this->travel(61)->minutes();

    $this->actingAs($buyer)->postJson(route('visits.store', engagementListing()), visitPayload())->assertCreated();
});

describe('date and time', function (): void {
    it('accepts the first and last allowed day and time', function (): void {
        $buyer = engagementBuyer();

        foreach ([[visitDate(0), '21:00'], [visitDate(30), '08:00']] as [$date, $time]) {
            $this->travelTo(CarbonImmutable::parse(visitDate(0).' 07:00', 'Asia/Dhaka'));

            $this->actingAs($buyer)
                ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => $date, 'preferred_time' => $time]))
                ->assertCreated();
        }
    });

    it('rejects dates outside today..today+30', function (string|int $offset): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => visitDate((int) $offset)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preferred_date');
    })->with([-1, 31, 90]);

    it('rejects malformed dates and times', function (array $overrides, string $field): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    })->with([
        'missing date' => [['preferred_date' => null], 'preferred_date'],
        'text date' => [['preferred_date' => 'tomorrow'], 'preferred_date'],
        'missing time' => [['preferred_time' => null], 'preferred_time'],
        'too early' => [['preferred_time' => '07:59'], 'preferred_time'],
        'too late' => [['preferred_time' => '21:01'], 'preferred_time'],
        'midnight' => [['preferred_time' => '00:00'], 'preferred_time'],
        'seconds' => [['preferred_time' => '10:00:00'], 'preferred_time'],
        'text time' => [['preferred_time' => 'noon'], 'preferred_time'],
    ]);

    it('rejects a time that has already passed today', function (): void {
        $this->travelTo(CarbonImmutable::parse(visitDate(0).' 14:00', 'Asia/Dhaka'));

        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => visitDate(0), 'preferred_time' => '13:30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('preferred_time');

        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => visitDate(0), 'preferred_time' => '15:00']))
            ->assertCreated();
    });

    it('counts today in Bangladesh time, not UTC', function (): void {
        // 20:00 UTC on the 10th is already 02:00 on the 11th in Dhaka.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 20:00:00', 'UTC'));

        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => '2026-12-10', 'preferred_time' => '10:00']))
            ->assertUnprocessable();

        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['preferred_date' => '2026-12-11', 'preferred_time' => '10:00']))
            ->assertCreated();
    });

    it('limits the message length and strips markup', function (): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['message' => str_repeat('x', 1001)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['message' => '  <b>Hello</b> <script>x</script>  ']))
            ->assertCreated();

        expect(VisitRequest::query()->sole()->message)->toBe('Hello x');
    });

    it('treats an empty message as none', function (): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['message' => '   ']))
            ->assertCreated();

        expect(VisitRequest::query()->sole()->message)->toBeNull();
    });
});

describe('buyer phone', function (): void {
    it('is not stored unless the buyer chooses to share it', function (): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['buyer_phone' => '01712345678']))
            ->assertCreated();

        expect(VisitRequest::query()->sole()->buyer_phone)->toBeNull();
    });

    it('defaults to the account phone when sharing', function (): void {
        $buyer = engagementBuyer();
        $buyer->forceFill(['phone' => '01811111111'])->save();

        $this->actingAs($buyer)
            ->postJson(route('visits.store', engagementListing()), visitPayload(['share_phone' => true]))
            ->assertCreated();

        expect(VisitRequest::query()->sole()->buyer_phone)->toBe('01811111111');
    });

    it('stores a different number the buyer typed, normalised', function (): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['share_phone' => true, 'buyer_phone' => '+8801912345678']))
            ->assertCreated();

        expect(VisitRequest::query()->sole()->buyer_phone)->toBe('01912345678');
    });

    it('rejects an invalid number', function (): void {
        $this->actingAs(engagementBuyer())
            ->postJson(route('visits.store', engagementListing()), visitPayload(['share_phone' => true, 'buyer_phone' => '12345']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('buyer_phone');
    });

    it('asks for a number when sharing without one on the account', function (): void {
        $buyer = engagementBuyer();
        $buyer->forceFill(['phone' => null])->save();

        $this->actingAs($buyer)
            ->postJson(route('visits.store', engagementListing()), visitPayload(['share_phone' => true]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('buyer_phone');
    });
});

it('keeps the listing status untouched', function (): void {
    $property = engagementListing();

    $this->actingAs(engagementBuyer())->postJson(route('visits.store', $property), visitPayload())->assertCreated();

    expect($property->fresh()->status)->toBe(PropertyStatus::Approved);
});
