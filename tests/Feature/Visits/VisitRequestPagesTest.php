<?php

use App\Enums\VisitStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestNotification;
use App\Services\VisitWorkflow;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

describe('my visits page', function (): void {
    it('requires an approved signed-in user', function (): void {
        $this->get(route('visits.index'))->assertRedirect('/login');
        $this->actingAs(User::factory()->pending()->create())->get(route('visits.index'))->assertRedirect('/account/status');
    });

    it('lists what I asked for and what I received, separately', function (): void {
        $scenario = visitScenario();
        $other = visitScenario();

        $this->actingAs($scenario['buyer'])->get(route('visits.index', ['tab' => 'sent']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard/visits/index')
                ->where('tab', 'sent')
                ->where('counts', ['received' => 0, 'received_pending' => 0, 'sent' => 1])
                ->has('visits.data', 1)
                ->where('visits.data.0.id', $scenario['visit']->id)
                ->where('visits.data.0.counterpart_name', $scenario['seller']->name)
                ->where('visits.data.0.actions.cancel', true)
                ->where('visits.data.0.actions.accept', false));

        $this->actingAs($scenario['seller'])->get(route('visits.index', ['tab' => 'received']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'received')
                ->where('counts', ['received' => 1, 'received_pending' => 1, 'sent' => 0])
                ->has('visits.data', 1)
                ->where('visits.data.0.id', $scenario['visit']->id)
                ->where('visits.data.0.counterpart_name', $scenario['buyer']->name)
                ->where('visits.data.0.actions.accept', true)
                ->where('visits.data.0.actions.reject', true)
                ->where('visits.data.0.actions.reschedule', true)
                ->where('visits.data.0.actions.complete', false)
                ->where('visits.data.0.actions.cancel', false));

        expect($other['visit']->id)->not->toBe($scenario['visit']->id);
    });

    it('never shows another user\'s requests, even by tab', function (): void {
        $scenario = visitScenario();
        $stranger = engagementBuyer();

        foreach (['sent', 'received'] as $tab) {
            $this->actingAs($stranger)->get(route('visits.index', ['tab' => $tab]))
                ->assertInertia(fn (Assert $page) => $page->has('visits.data', 0));
        }

        expect($scenario['visit']->exists)->toBeTrue();
    });

    it('defaults sellers to received and buyers to sent', function (): void {
        $this->actingAs(User::factory()->approved()->seller()->create())->get(route('visits.index'))
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'received'));
        $this->actingAs(engagementBuyer())->get(route('visits.index'))
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'sent'));
    });

    it('filters by status and rejects unknown values', function (): void {
        $property = engagementListing();
        $buyer = engagementBuyer();
        VisitRequest::factory()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id]);
        VisitRequest::factory()->accepted()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id]);

        $this->actingAs($buyer)->get(route('visits.index', ['tab' => 'sent', 'status' => 'accepted']))
            ->assertInertia(fn (Assert $page) => $page->has('visits.data', 1)->where('visits.data.0.status', 'accepted'));

        $this->actingAs($buyer)->get(route('visits.index', ['tab' => 'sent', 'status' => 'bogus']))
            ->assertSessionHasErrors('status');
    });

    it('paginates', function (): void {
        $property = engagementListing();
        $buyer = engagementBuyer();
        VisitRequest::factory()->count(12)->cancelled()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id]);

        $this->actingAs($buyer)->get(route('visits.index', ['tab' => 'sent']))
            ->assertInertia(fn (Assert $page) => $page->has('visits.data', 10)->where('visits.total', 12));
    });

    it('flags requests whose listing is no longer public', function (): void {
        $scenario = visitScenario();
        $scenario['property']->forceFill(['status' => 'rented'])->save();

        $this->actingAs($scenario['buyer'])->get(route('visits.index', ['tab' => 'sent']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('visits.data.0.property.available', false)
                ->where('visits.data.0.property.slug', null));
    });

    it('offers complete only once the visit date has come', function (): void {
        $future = visitScenario('accepted', ['preferred_date' => visitDate(3)]);
        $today = visitScenario('accepted', ['preferred_date' => visitDate(0)]);

        $this->actingAs($future['seller'])->get(route('visits.index'))
            ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.actions.complete', false));
        $this->actingAs($today['seller'])->get(route('visits.index'))
            ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.actions.complete', true));
    });

    it('works in English too', function (): void {
        $scenario = visitScenario();

        $this->actingAs($scenario['buyer'])->get('/en/my-visits')->assertOk();
    });
});

describe('phone privacy', function (): void {
    it('hides the buyer\'s shared phone from the seller until the visit is accepted', function (): void {
        $scenario = visitScenario('pending', ['buyer_phone' => '01712345678']);

        $this->actingAs($scenario['seller'])->get(route('visits.index', ['tab' => 'received']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('visits.data.0.counterpart_phone', null)
                ->where('visits.data.0.shared_phone', true)
                ->where('visits.data.0.message', $scenario['visit']->message));

        $scenario['visit']->forceFill(['status' => VisitStatus::Accepted])->save();

        $this->actingAs($scenario['seller'])->get(route('visits.index', ['tab' => 'received']))
            ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.counterpart_phone', '01712345678'));
    });

    it('hides the owner\'s phone from the buyer until accepted, and again once closed', function (): void {
        $scenario = visitScenario();

        foreach ([['pending', null], ['rescheduled', null], ['accepted', '01711111111'], ['rejected', null], ['completed', null], ['cancelled', null]] as [$status, $expected]) {
            $scenario['visit']->forceFill(['status' => $status])->save();

            $this->actingAs($scenario['buyer'])->get(route('visits.index', ['tab' => 'sent']))
                ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.counterpart_phone', $expected));
        }
    });

    it('shows no number when the buyer did not share one or the owner hides theirs', function (): void {
        $scenario = visitScenario('accepted');

        $this->actingAs($scenario['seller'])->get(route('visits.index', ['tab' => 'received']))
            ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.counterpart_phone', null)->where('visits.data.0.shared_phone', false));

        $scenario['property']->forceFill(['show_phone' => false])->save();

        $this->actingAs($scenario['buyer'])->get(route('visits.index', ['tab' => 'sent']))
            ->assertInertia(fn (Assert $page) => $page->where('visits.data.0.counterpart_phone', null));
    });

    it('never puts the other party\'s email or an unaccepted phone in the page props', function (): void {
        $scenario = visitScenario('pending', ['buyer_phone' => '01712345678']);

        foreach (['seller' => ['received', 'buyer'], 'buyer' => ['sent', 'seller']] as $viewer => [$tab, $other]) {
            $json = $this->actingAs($scenario[$viewer])->get(route('visits.index', ['tab' => $tab]))->getContent();

            expect($json)->not->toContain('01712345678')
                ->not->toContain('01711111111')
                ->not->toContain((string) $scenario[$other]->email);
        }
    });
});

describe('admin list', function (): void {
    it('is for admins only', function (): void {
        $url = route('admin.visits.index');

        $this->get($url)->assertRedirect('/admin/login');

        foreach ([engagementBuyer(), User::factory()->approved()->seller()->create()] as $user) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    });

    it('lists every request read-only, filtered by status, without contact details', function (): void {
        $scenario = visitScenario('pending', ['buyer_phone' => '01712345678']);
        $accepted = visitScenario('accepted');
        $admin = User::factory()->approved()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.visits.index'));
        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/visits/index')
            ->has('visits.data', 2)
            ->where('counts.pending', 1)
            ->where('counts.accepted', 1)
            ->where('counts.completed', 0)
            ->where('filters.status', 'all'));

        expect($response->getContent())->not->toContain('01712345678');

        $this->actingAs($admin)->get(route('admin.visits.index', ['status' => 'accepted']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('visits.data', 1)
                ->where('visits.data.0.id', $accepted['visit']->id)
                ->where('visits.data.0.buyer_name', $accepted['buyer']->name)
                ->where('visits.data.0.seller_name', $accepted['seller']->name));

        $this->actingAs($admin)->get(route('admin.visits.index', ['status' => 'bogus']))->assertSessionHasErrors('status');

        expect($scenario['visit']->exists)->toBeTrue();
    });

    it('has no way to change a request', function (): void {
        $scenario = visitScenario();
        $admin = User::factory()->approved()->admin()->create();

        foreach (['accept', 'reject', 'complete', 'cancel'] as $action) {
            $this->actingAs($admin)->postJson(route("visits.{$action}", $scenario['visit']))->assertNotFound();
        }

        expect($scenario['visit']->fresh()->status)->toBe(VisitStatus::Pending);
    });
});

describe('workflow service', function (): void {
    it('re-checks the status under lock so a stale click cannot win', function (): void {
        $scenario = visitScenario();
        $stale = VisitRequest::query()->findOrFail($scenario['visit']->id);

        VisitRequest::query()->whereKey($stale->id)->update(['status' => 'cancelled']);

        expect(fn () => app(VisitWorkflow::class)->accept($stale, $scenario['seller']))
            ->toThrow(ValidationException::class);
        expect($stale->fresh()->status)->toBe(VisitStatus::Cancelled);
    });

    it('treats the booking window and slot rules as one rule', function (): void {
        expect(VisitWorkflow::isBookableSlot(visitDate(1), '08:00'))->toBeTrue()
            ->and(VisitWorkflow::isBookableSlot(visitDate(1), '21:00'))->toBeTrue()
            ->and(VisitWorkflow::isBookableSlot(visitDate(1), '21:01'))->toBeFalse()
            ->and(VisitWorkflow::isBookableSlot(visitDate(31), '10:00'))->toBeFalse()
            ->and(VisitWorkflow::isBookableSlot(visitDate(-1), '10:00'))->toBeFalse();
    });
});

describe('notification content', function (): void {
    it('renders every event in both languages without leaking contact details', function (string $event, string $locale): void {
        $recipient = User::factory()->approved()->create(['locale' => $locale]);
        $notification = new VisitRequestNotification($event, 'Karim', 'Flat in Uttara', visitDate(2), '11:00');

        App::setLocale($locale);
        $mail = $notification->toMail($recipient);
        $text = $mail->subject.' '.implode(' ', $mail->introLines).' '.$mail->actionText;
        $data = $notification->toArray($recipient);

        expect($notification->via($recipient))->toBe(['database', 'mail'])
            ->and($text)->not->toContain('visits.')
            ->and($text)->toContain('Flat in Uttara')
            ->and($mail->actionUrl)->toContain('/my-visits?tab=')
            ->and($data['type'])->toBe("visit.{$event}")
            ->and($data['params'])->toBe(['actor' => 'Karim', 'property' => 'Flat in Uttara'])
            ->and($data['title_key'])->toBe("notifications.visit.{$event}.title");
    })->with([
        ...collect(array_merge(VisitRequestNotification::SELLER_EVENTS, VisitRequestNotification::BUYER_EVENTS))
            ->crossJoin(['bn', 'en'])
            ->mapWithKeys(fn (array $pair): array => ["{$pair[0]} {$pair[1]}" => $pair])
            ->all(),
    ]);

    it('points the owner at received and the buyer at sent', function (): void {
        $user = User::factory()->approved()->create();

        foreach (VisitRequestNotification::SELLER_EVENTS as $event) {
            expect((new VisitRequestNotification($event, 'A', 'B'))->toArray($user)['url'])->toBe('/my-visits?tab=received');
        }

        foreach (VisitRequestNotification::BUYER_EVENTS as $event) {
            expect((new VisitRequestNotification($event, 'A', 'B'))->toArray($user)['url'])->toBe('/my-visits?tab=sent');
        }
    });

    it('survives a queue serialisation round trip', function (): void {
        $restored = unserialize(serialize(new VisitRequestNotification('accepted', 'Karim', 'Flat', '2026-12-30', '11:00')));

        expect($restored)->toBeInstanceOf(VisitRequestNotification::class)->and($restored->type())->toBe('visit.accepted');
    });
});

it('creates no stray listings when building scenarios', function (): void {
    visitScenario();

    expect(Property::query()->count())->toBe(1);
});
