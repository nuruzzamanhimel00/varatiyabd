<?php

use App\Enums\ContactMessageStatus;
use App\Enums\PropertyStatus;
use App\Enums\ReportStatus;
use App\Enums\TicketStatus;
use App\Enums\VisitStatus;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\AdminStats;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    Cache::flush();
    $this->admin = User::factory()->approved()->admin()->create();
    $this->owner = User::factory()->approved()->seller()->create();
});

/**
 * Create a listing for the shared owner without spawning extra users.
 *
 * @param  array<string, mixed>  $attributes
 */
function adminDashboardListing(string $state, array $attributes = []): Property
{
    return Property::factory()->{$state}()->create([
        'user_id' => test()->owner->id,
        'approved_by' => null,
        ...$attributes,
    ]);
}

it('sends guests to the admin login and forbids non admins', function (): void {
    $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    $this->get('/en/admin/dashboard')->assertRedirect();

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->approved()->{$role}()->create());
        $this->get('/admin/dashboard')->assertForbidden();
    }

    $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();
});

it('does not let a non approved admin in', function (): void {
    $this->actingAs(User::factory()->admin()->suspended()->create())
        ->get('/admin/dashboard')
        ->assertRedirect('/account/status');
});

it('counts users by status and highlights the approval queue', function (): void {
    User::factory()->pending()->count(3)->create();
    User::factory()->rejected()->count(2)->create();
    User::factory()->suspended()->create();
    User::factory()->blocked()->count(4)->create();

    $stats = AdminStats::summary();

    expect($stats['users']['by_status'])->toBe([
        'pending' => 3,
        'approved' => 2,
        'rejected' => 2,
        'suspended' => 1,
        'blocked' => 4,
    ])->and($stats['users']['total'])->toBe(12);
});

it('counts listings by every status, including soft deleted ones', function (): void {
    adminDashboardListing('pending');
    adminDashboardListing('pending');
    adminDashboardListing('approved');
    adminDashboardListing('rented');
    adminDashboardListing('expired');
    adminDashboardListing('draft');
    adminDashboardListing('rejected');
    adminDashboardListing('approved')->delete();

    $byStatus = AdminStats::summary()['properties']['by_status'];

    expect($byStatus)->toHaveKeys(array_map(fn (PropertyStatus $status): string => $status->value, PropertyStatus::cases()))
        ->and($byStatus['pending'])->toBe(2)
        ->and($byStatus['approved'])->toBe(2)
        ->and($byStatus['rented'])->toBe(1)
        ->and($byStatus['expired'])->toBe(1)
        ->and($byStatus['draft'])->toBe(1)
        ->and($byStatus['rejected'])->toBe(1)
        ->and($byStatus['archived'])->toBe(0)
        ->and(AdminStats::summary()['properties']['total'])->toBe(8);
});

it('counts reports that are open or being reviewed', function (): void {
    $property = adminDashboardListing('approved');
    PropertyReport::factory()->count(2)->create(['property_id' => $property->id]);
    PropertyReport::factory()->create(['property_id' => $property->id, 'status' => ReportStatus::Reviewing]);
    PropertyReport::factory()->resolved()->create(['property_id' => $property->id]);
    PropertyReport::factory()->create(['property_id' => $property->id, 'status' => ReportStatus::Dismissed]);

    expect(AdminStats::summary()['reports'])->toBe(['open' => 2, 'reviewing' => 1]);
});

it('uses an inclusive 7 and 30 day window for new rows and inquiries', function (): void {
    $this->travelTo(now()->startOfMinute());

    User::factory()->create(['created_at' => now()->subDays(6)->subHours(23)]);
    User::factory()->create(['created_at' => now()->subDays(7)->subMinute()]);
    adminDashboardListing('draft', ['created_at' => now()->subDays(7)]);
    adminDashboardListing('draft', ['created_at' => now()->subDays(7)->subSecond()]);

    $property = adminDashboardListing('approved');
    $buyer = User::factory()->approved()->buyer()->create();
    foreach ([now()->subDays(6), now()->subDays(7), now()->subDays(7)->subSecond(), now()->subDays(30), now()->subDays(31)] as $when) {
        Inquiry::factory()->create(['property_id' => $property->id, 'buyer_id' => $buyer->id, 'created_at' => $when]);
    }

    $stats = AdminStats::summary();

    // admin, owner, buyer and the 6d23h user are inside the window; the 7d+1m user is not.
    expect($stats['users']['new_7d'])->toBe(4)
        ->and($stats['properties']['new_7d'])->toBe(2)
        ->and($stats['inquiries'])->toBe(['last_7d' => 2, 'last_30d' => 4]);
});

it('caches the numbers for sixty seconds', function (): void {
    expect(AdminStats::summary()['users']['by_status']['pending'])->toBe(0);

    User::factory()->pending()->create();

    expect(AdminStats::summary()['users']['by_status']['pending'])->toBe(0);

    $this->travel(AdminStats::CACHE_SECONDS + 1)->seconds();
    expect(AdminStats::summary()['users']['by_status']['pending'])->toBe(1);

    User::factory()->pending()->create();
    AdminStats::forget();
    expect(AdminStats::summary()['users']['by_status']['pending'])->toBe(2);
});

it('renders the overview with the numbers the cards link from', function (): void {
    User::factory()->pending()->count(2)->create();
    $property = adminDashboardListing('pending');
    PropertyReport::factory()->create(['property_id' => $property->id]);

    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/dashboard')
            ->where('stats.users.by_status.pending', 2)
            ->where('stats.properties.by_status.pending', 1)
            ->where('stats.reports.open', 1)
            ->missing('activity'));
});

it('links the attention cards to filters the target pages really accept', function (): void {
    User::factory()->pending()->create();
    adminDashboardListing('pending');
    $property = adminDashboardListing('approved');
    PropertyReport::factory()->create(['property_id' => $property->id]);

    $this->actingAs($this->admin);

    $this->get('/admin/users?status=pending')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('filters.status', 'pending')->has('users.data', 1));
    $this->get('/admin/properties?status=pending')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('filters.status', 'pending')->has('properties.data', 1));
    $this->get('/admin/property-reports?status=open')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('filters.status', 'open')->has('reports.data', 1));
});

it('defers the latest fifteen activity entries without private fields', function (): void {
    $actor = User::factory()->approved()->create(['name' => 'Nasrin Akter']);

    foreach (range(1, 17) as $number) {
        ActivityLogger::log($actor, 'user.approved', $actor, ['secret' => "note-{$number}"]);
    }
    ActivityLogger::log(null, 'custom.unknown_action');

    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('activity')
            ->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded
                ->has('activity', 15)
                ->where('activity.0.action', 'custom.unknown_action')
                ->where('activity.0.actor_name', null)
                ->where('activity.1.actor_name', 'Nasrin Akter')
                ->where('activity.1.subject_type', 'user')
                ->where('activity.1.subject_id', $actor->id)
                ->has('activity.1', 6)));
});

it('keeps the activity feed fresh while the counts are cached', function (): void {
    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();

    ActivityLogger::log($this->admin, 'report.resolved');

    $this->get('/admin/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded
            ->where('activity.0.action', 'report.resolved')));

    expect(ActivityLog::query()->count())->toBe(1);
});

it('does not grow its query count with the amount of data', function (): void {
    $this->actingAs($this->admin);

    $measure = function (): int {
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/admin/dashboard')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded->has('activity')));
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    ActivityLogger::log($this->admin, 'user.approved', $this->owner);
    $small = $measure();

    foreach (range(1, 20) as $unused) {
        User::factory()->pending()->create();
        adminDashboardListing('pending');
        ActivityLogger::log(User::factory()->create(), 'property.approved');
    }
    $large = $measure();

    expect($large)->toBeLessThanOrEqual($small)->and($large)->toBeLessThan(40);
});

it('counts open tickets, new contact messages and pending visit requests', function (): void {
    SupportTicket::factory()->count(2)->create(['status' => TicketStatus::Open]);
    SupportTicket::factory()->resolved()->create();
    ContactMessage::factory()->count(3)->create(['status' => ContactMessageStatus::New]);
    ContactMessage::factory()->create(['status' => ContactMessageStatus::Read]);
    VisitRequest::factory()->create(['status' => VisitStatus::Pending]);
    VisitRequest::factory()->accepted()->create();

    expect(AdminStats::summary()['support'])->toBe([
        'open_tickets' => 2,
        'new_messages' => 3,
        'pending_visits' => 1,
    ]);
});
