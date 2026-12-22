<?php

use App\Enums\PropertyStatus;
use App\Enums\ReportStatus;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\User;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

it('lets a user report a public listing', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)
        ->postJson(route('reports.store', $property), ['reason' => 'fake_property', 'details' => 'The photos are stolen.'])
        ->assertCreated()
        ->assertJson(['reported' => true]);

    $report = PropertyReport::query()->sole();
    expect($report->reporter_id)->toBe($buyer->id)
        ->and($report->property_id)->toBe($property->id)
        ->and($report->status)->toBe(ReportStatus::Open)
        ->and($property->fresh()->status)->toBe(PropertyStatus::Approved);
});

it('works as a normal form submit too', function (): void {
    $this->actingAs(engagementBuyer())
        ->from('/somewhere')
        ->post(route('reports.store', engagementListing()), ['reason' => 'other'])
        ->assertRedirect('/somewhere')
        ->assertSessionHas('success');
});

it('validates the reason', function (array $payload): void {
    $this->actingAs(engagementBuyer())
        ->postJson(route('reports.store', engagementListing()), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason');
})->with([
    'missing' => [[]],
    'unknown' => [['reason' => 'bad']],
]);

it('rejects over-long details', function (): void {
    $this->actingAs(engagementBuyer())
        ->postJson(route('reports.store', engagementListing()), ['reason' => 'other', 'details' => str_repeat('x', 1001)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('details');
});

it('requires an approved signed-in user', function (): void {
    $property = engagementListing();

    $this->post(route('reports.store', $property), ['reason' => 'other'])->assertRedirect('/login');
    $this->actingAs(User::factory()->pending()->create())
        ->post(route('reports.store', $property), ['reason' => 'other'])
        ->assertRedirect('/account/status');

    expect(PropertyReport::query()->count())->toBe(0);
});

it('does not let owners report their own listing', function (): void {
    $property = engagementListing();

    $this->actingAs($property->owner)
        ->postJson(route('reports.store', $property), ['reason' => 'other'])
        ->assertForbidden();
});

it('only accepts reports for publicly visible listings', function (): void {
    $pending = Property::factory()->pending()->create();
    $rented = Property::factory()->rented()->create();

    foreach ([$pending, $rented] as $property) {
        $this->actingAs(engagementBuyer())
            ->postJson(route('reports.store', $property), ['reason' => 'other'])
            ->assertNotFound();
    }

    expect(PropertyReport::query()->count())->toBe(0);
});

it('allows one open report per user per listing', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)->postJson(route('reports.store', $property), ['reason' => 'other'])->assertCreated();
    $this->actingAs($buyer)->postJson(route('reports.store', $property), ['reason' => 'fake_property'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reason');

    $this->actingAs(engagementBuyer())->postJson(route('reports.store', $property), ['reason' => 'other'])->assertCreated();

    expect(PropertyReport::query()->count())->toBe(2);

    PropertyReport::query()->where('reporter_id', $buyer->id)->update(['status' => 'resolved']);
    $this->actingAs($buyer)->postJson(route('reports.store', $property), ['reason' => 'other'])->assertCreated();
});

it('limits reports per day', function (): void {
    config(['varatiya.rate_limits.reports_per_day' => 2]);
    $buyer = engagementBuyer();

    foreach (range(1, 2) as $ignored) {
        $this->actingAs($buyer)->postJson(route('reports.store', engagementListing()), ['reason' => 'other'])
            ->assertCreated();
    }

    $response = $this->actingAs($buyer)->postJson(route('reports.store', engagementListing()), ['reason' => 'other'])
        ->assertStatus(429);

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
});

describe('admin review', function (): void {
    it('is for admins only', function (): void {
        $report = PropertyReport::factory()->create();
        $routes = [
            ['get', route('admin.reports.index')],
            ['get', route('admin.reports.show', $report)],
            ['post', route('admin.reports.resolve', $report)],
            ['post', route('admin.reports.dismiss', $report)],
        ];

        foreach ([User::factory()->approved()->seller()->create(), engagementBuyer()] as $user) {
            foreach ($routes as [$method, $url]) {
                $this->actingAs($user)->{$method}($url, ['note' => 'x'])->assertForbidden();
            }
        }

        auth()->logout();

        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect('/admin/login');
        }

        expect($report->fresh()->status)->toBe(ReportStatus::Open);
    });

    it('lists reports with filters, counts and pagination', function (): void {
        $admin = User::factory()->approved()->admin()->create();
        PropertyReport::factory()->count(16)->create(['reason' => 'fake_property']);
        PropertyReport::factory()->resolved()->create(['reason' => 'other']);

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/reports/index')
                ->where('filters.status', 'open')
                ->where('counts.open', 16)
                ->where('counts.resolved', 1)
                ->has('reports.data', 15)
                ->where('reports.total', 16));

        $this->actingAs($admin)->get(route('admin.reports.index', ['status' => 'resolved']))
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1));

        $this->actingAs($admin)->get(route('admin.reports.index', ['status' => 'all', 'reason' => 'other']))
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1)->where('filters.reason', 'other'));

        $this->actingAs($admin)->get(route('admin.reports.index', ['status' => 'bogus']))
            ->assertSessionHasErrors('status');
    });

    it('shows a report with the other open reports for the same listing', function (): void {
        $admin = User::factory()->approved()->admin()->create();
        $property = engagementListing();
        $report = PropertyReport::factory()->create(['property_id' => $property->id, 'details' => 'Looks fake']);
        PropertyReport::factory()->create(['property_id' => $property->id]);
        PropertyReport::factory()->resolved()->create(['property_id' => $property->id]);
        PropertyReport::factory()->create();

        $this->actingAs($admin)->get(route('admin.reports.show', $report))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/reports/show')
                ->where('report.id', $report->id)
                ->where('report.details', 'Looks fake')
                ->where('property.id', $property->id)
                ->where('property.is_public', true)
                ->has('other_reports', 1));
    });

    it('resolves a report, logs it, notifies the reporter and never hides the listing', function (): void {
        Notification::fake();
        $admin = User::factory()->approved()->admin()->create();
        $property = engagementListing();
        $report = PropertyReport::factory()->create(['property_id' => $property->id]);

        $this->actingAs($admin)
            ->post(route('admin.reports.resolve', $report), ['note' => 'Asked the owner to fix the price.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $report->refresh();
        expect($report->status)->toBe(ReportStatus::Resolved)
            ->and($report->handled_by)->toBe($admin->id)
            ->and($report->resolved_at)->not->toBeNull()
            ->and($report->resolution_note)->toBe('Asked the owner to fix the price.')
            ->and($property->fresh()->status)->toBe(PropertyStatus::Approved)
            ->and(ActivityLog::query()->where('action', 'report.resolved')->where('user_id', $admin->id)->count())->toBe(1);

        Notification::assertSentTo($report->reporter, ReportResolved::class, function (ReportResolved $notification) use ($report): bool {
            $payload = json_encode($notification->toArray($report->reporter), JSON_THROW_ON_ERROR);

            return ! str_contains($payload, 'Asked the owner');
        });
    });

    it('requires an action note to resolve', function (): void {
        $admin = User::factory()->approved()->admin()->create();
        $report = PropertyReport::factory()->create();

        $this->actingAs($admin)->post(route('admin.reports.resolve', $report), ['note' => ''])
            ->assertSessionHasErrors('note');

        expect($report->fresh()->status)->toBe(ReportStatus::Open);
    });

    it('dismisses a report with an optional note', function (): void {
        Notification::fake();
        $admin = User::factory()->approved()->admin()->create();
        $report = PropertyReport::factory()->create();

        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report))
            ->assertRedirect()
            ->assertSessionHas('success');

        expect($report->fresh()->status)->toBe(ReportStatus::Dismissed)
            ->and(ActivityLog::query()->where('action', 'report.dismissed')->count())->toBe(1);

        Notification::assertSentTo($report->reporter, ReportDismissed::class);
    });

    it('does not close a report twice', function (): void {
        $admin = User::factory()->approved()->admin()->create();
        $report = PropertyReport::factory()->resolved()->create();

        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report))
            ->assertRedirect()
            ->assertSessionHas('error');

        expect($report->fresh()->status)->toBe(ReportStatus::Resolved);
    });
});
