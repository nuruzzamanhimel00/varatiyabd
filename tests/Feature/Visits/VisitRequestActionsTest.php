<?php

use App\Enums\VisitStatus;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestNotification;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/Helpers.php';

/**
 * Every action endpoint with who calls it, the body it needs and the
 * statuses it works from (the transition table, seen from the HTTP side).
 *
 * @return array<string, array{route: string, party: string, body: array<string, mixed>, from: list<string>, to: string}>
 */
function visitActions(): array
{
    return [
        'accept' => ['route' => 'visits.accept', 'party' => 'seller', 'body' => [], 'from' => ['pending'], 'to' => 'accepted'],
        'reject' => ['route' => 'visits.reject', 'party' => 'seller', 'body' => ['note' => 'Sorry'], 'from' => ['pending', 'accepted'], 'to' => 'rejected'],
        'reschedule' => ['route' => 'visits.reschedule', 'party' => 'seller', 'body' => ['suggested_date' => visitDate(6), 'suggested_time' => '15:30', 'note' => 'Try later'], 'from' => ['pending', 'accepted'], 'to' => 'rescheduled'],
        'complete' => ['route' => 'visits.complete', 'party' => 'seller', 'body' => [], 'from' => ['accepted'], 'to' => 'completed'],
        'cancel' => ['route' => 'visits.cancel', 'party' => 'buyer', 'body' => [], 'from' => ['pending', 'accepted', 'rescheduled'], 'to' => 'cancelled'],
        'accept-reschedule' => ['route' => 'visits.accept-reschedule', 'party' => 'buyer', 'body' => [], 'from' => ['rescheduled'], 'to' => 'accepted'],
    ];
}

/**
 * @return array<string, array{string, string}>
 */
function visitActionStatusPairs(): array
{
    $pairs = [];

    foreach (array_keys(visitActions()) as $action) {
        foreach (['pending', 'accepted', 'rejected', 'rescheduled', 'completed', 'cancelled'] as $status) {
            $pairs["{$action} from {$status}"] = [$action, $status];
        }
    }

    return $pairs;
}

it('runs every allowed action and refuses every other one', function (string $action, string $status): void {
    $config = visitActions()[$action];
    $scenario = visitScenario($status, ['preferred_date' => visitDate(0), 'preferred_time' => '20:00']);
    $actor = $scenario[$config['party']];
    $allowed = in_array($status, $config['from'], true);

    $response = $this->actingAs($actor)->postJson(route($config['route'], $scenario['visit']), $config['body']);

    if ($allowed) {
        $response->assertOk()->assertJson(['status' => $config['to']]);
        expect($scenario['visit']->fresh()->status->value)->toBe($config['to']);
    } else {
        $response->assertForbidden();
        expect($scenario['visit']->fresh()->status->value)->toBe($status);
    }
})->with(visitActionStatusPairs());

it('refuses the other party\'s actions', function (string $action): void {
    $config = visitActions()[$action];
    $scenario = visitScenario($config['from'][0], ['preferred_date' => visitDate(0)]);
    $wrong = $scenario[$config['party'] === 'seller' ? 'buyer' : 'seller'];

    $this->actingAs($wrong)->postJson(route($config['route'], $scenario['visit']), $config['body'])->assertForbidden();

    expect($scenario['visit']->fresh()->status->value)->toBe($config['from'][0]);
})->with(array_keys(visitActions()));

it('hides requests from everyone who is not a party (IDOR)', function (string $action): void {
    $config = visitActions()[$action];
    $scenario = visitScenario($config['from'][0], ['preferred_date' => visitDate(0)]);

    foreach ([engagementBuyer(), User::factory()->approved()->seller()->create(), User::factory()->approved()->admin()->create()] as $stranger) {
        $this->actingAs($stranger)->postJson(route($config['route'], $scenario['visit']), $config['body'])->assertNotFound();
    }

    expect($scenario['visit']->fresh()->status->value)->toBe($config['from'][0]);
})->with(array_keys(visitActions()));

it('requires sign-in for every action', function (string $action): void {
    $config = visitActions()[$action];
    $scenario = visitScenario($config['from'][0]);

    $this->post(route($config['route'], $scenario['visit']), $config['body'])->assertRedirect('/login');
})->with(array_keys(visitActions()));

it('does not let a suspended account act', function (): void {
    $scenario = visitScenario();
    $scenario['seller']->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($scenario['seller'])->postJson(route('visits.accept', $scenario['visit']))->assertForbidden();

    expect($scenario['visit']->fresh()->status)->toBe(VisitStatus::Pending);
});

it('answers 404 for a request that does not exist', function (): void {
    $this->actingAs(engagementBuyer())->postJson(route('visits.cancel', 99999))->assertNotFound();
});

describe('seller', function (): void {
    it('accepts and stamps the response time', function (): void {
        Notification::fake();
        $scenario = visitScenario();

        $this->actingAs($scenario['seller'])->post(route('visits.accept', $scenario['visit']))->assertRedirect()->assertSessionHas('success');

        $visit = $scenario['visit']->fresh();
        expect($visit->status)->toBe(VisitStatus::Accepted)
            ->and($visit->responded_at)->not->toBeNull()
            ->and(ActivityLog::query()->where('action', 'visit.accepted')->count())->toBe(1);

        Notification::assertSentTo($scenario['buyer'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'accepted');
    });

    it('rejects with an optional note', function (): void {
        Notification::fake();
        $scenario = visitScenario();

        $this->actingAs($scenario['seller'])->postJson(route('visits.reject', $scenario['visit']), ['note' => 'Not this week'])->assertOk();

        expect($scenario['visit']->fresh()->seller_note)->toBe('Not this week');
        Notification::assertSentTo($scenario['buyer'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'rejected');

        $other = visitScenario();
        $this->actingAs($other['seller'])->postJson(route('visits.reject', $other['visit']))->assertOk();
        expect($other['visit']->fresh()->seller_note)->toBeNull();
    });

    it('limits the note length', function (): void {
        $scenario = visitScenario();

        $this->actingAs($scenario['seller'])
            ->postJson(route('visits.reject', $scenario['visit']), ['note' => str_repeat('x', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('note');
    });

    it('suggests another time and notifies the buyer', function (): void {
        Notification::fake();
        $scenario = visitScenario();

        $this->actingAs($scenario['seller'])
            ->postJson(route('visits.reschedule', $scenario['visit']), ['suggested_date' => visitDate(6), 'suggested_time' => '15:30', 'note' => 'Afternoon is better'])
            ->assertOk();

        $visit = $scenario['visit']->fresh();
        expect($visit->status)->toBe(VisitStatus::Rescheduled)
            ->and($visit->suggested_date?->toDateString())->toBe(visitDate(6))
            ->and($visit->suggested_time)->toBe('15:30')
            ->and($visit->seller_note)->toBe('Afternoon is better')
            ->and($visit->preferred_time)->toBe('11:00');

        Notification::assertSentTo($scenario['buyer'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'rescheduled'
            && $notification->date === visitDate(6)
            && $notification->time === '15:30');
    });

    it('validates the suggested date and time like a request', function (array $body, string $field): void {
        $scenario = visitScenario();

        $this->actingAs($scenario['seller'])
            ->postJson(route('visits.reschedule', $scenario['visit']), $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        expect($scenario['visit']->fresh()->status)->toBe(VisitStatus::Pending);
    })->with([
        'missing' => [[], 'suggested_date'],
        'past' => [['suggested_date' => visitDate(-1), 'suggested_time' => '10:00'], 'suggested_date'],
        'too far' => [['suggested_date' => visitDate(31), 'suggested_time' => '10:00'], 'suggested_date'],
        'night' => [['suggested_date' => visitDate(2), 'suggested_time' => '23:00'], 'suggested_time'],
    ]);

    it('completes an accepted visit only on or after the visit date', function (): void {
        $future = visitScenario('accepted', ['preferred_date' => visitDate(2)]);

        $this->actingAs($future['seller'])->postJson(route('visits.complete', $future['visit']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        expect($future['visit']->fresh()->status)->toBe(VisitStatus::Accepted);

        $this->travel(2)->days();
        $this->actingAs($future['seller'])->postJson(route('visits.complete', $future['visit']))->assertOk();

        $visit = $future['visit']->fresh();
        expect($visit->status)->toBe(VisitStatus::Completed)->and($visit->completed_at)->not->toBeNull();
    });

    it('completes a visit whose date is today (Bangladesh time)', function (): void {
        Notification::fake();
        $today = visitScenario('accepted', ['preferred_date' => visitDate(0)]);

        $this->actingAs($today['seller'])->postJson(route('visits.complete', $today['visit']))->assertOk();

        Notification::assertSentTo($today['buyer'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'completed');
    });
});

describe('buyer', function (): void {
    it('cancels and tells the owner', function (): void {
        Notification::fake();
        $scenario = visitScenario('accepted');

        $this->actingAs($scenario['buyer'])->postJson(route('visits.cancel', $scenario['visit']))->assertOk();

        $visit = $scenario['visit']->fresh();
        expect($visit->status)->toBe(VisitStatus::Cancelled)->and($visit->cancelled_at)->not->toBeNull();
        Notification::assertSentTo($scenario['seller'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'cancelled');
        Notification::assertNotSentTo($scenario['buyer'], VisitRequestNotification::class);
    });

    it('accepts the suggested time, which becomes the visit time', function (): void {
        Notification::fake();
        $scenario = visitScenario('rescheduled');
        $suggested = $scenario['visit']->suggested_date?->toDateString();

        $this->actingAs($scenario['buyer'])->postJson(route('visits.accept-reschedule', $scenario['visit']))->assertOk();

        $visit = $scenario['visit']->fresh();
        expect($visit->status)->toBe(VisitStatus::Accepted)
            ->and($visit->preferred_date->toDateString())->toBe($suggested)
            ->and($visit->preferred_time)->toBe('16:00')
            ->and($visit->suggested_date)->toBeNull()
            ->and($visit->suggested_time)->toBeNull();

        Notification::assertSentTo($scenario['seller'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'reschedule_accepted');
    });

    it('tells the other party, whichever accept route the caller used', function (): void {
        Notification::fake();
        $scenario = visitScenario('rescheduled');

        $this->actingAs($scenario['buyer'])->postJson(route('visits.accept', $scenario['visit']))->assertOk();

        Notification::assertSentTo($scenario['seller'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'reschedule_accepted');
        Notification::assertNotSentTo($scenario['buyer'], VisitRequestNotification::class);

        Notification::fake();
        $pending = visitScenario('pending');

        $this->actingAs($pending['seller'])->postJson(route('visits.accept-reschedule', $pending['visit']))->assertOk();

        Notification::assertSentTo($pending['buyer'], VisitRequestNotification::class, fn (VisitRequestNotification $notification): bool => $notification->event === 'accepted');
        Notification::assertNotSentTo($pending['seller'], VisitRequestNotification::class);
    });

    it('can cancel after a suggestion and may then ask again', function (): void {
        $scenario = visitScenario('rescheduled');

        $this->actingAs($scenario['buyer'])->postJson(route('visits.cancel', $scenario['visit']))->assertOk();
        $this->actingAs($scenario['buyer'])->postJson(route('visits.store', $scenario['property']), visitPayload())->assertCreated();
    });
});

it('keeps a closed request closed (a second click is refused)', function (): void {
    $scenario = visitScenario();

    $this->actingAs($scenario['buyer'])->postJson(route('visits.cancel', $scenario['visit']))->assertOk();
    $this->actingAs($scenario['buyer'])->postJson(route('visits.cancel', $scenario['visit']))->assertForbidden();
    $this->actingAs($scenario['seller'])->postJson(route('visits.accept', $scenario['visit']))->assertForbidden();

    expect(VisitRequest::query()->sole()->status)->toBe(VisitStatus::Cancelled);
});
