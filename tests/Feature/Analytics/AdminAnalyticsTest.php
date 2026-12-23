<?php

use App\Enums\PropertyStatus;
use App\Enums\TicketStatus;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyReport;
use App\Models\PropertyView;
use App\Models\SupportTicket;
use App\Models\Upazila;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\AdminAnalytics;
use App\Support\DhakaTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;

/*
 * Frozen clock: 2026-12-23 10:00 UTC = 16:00 in Dhaka. For the 7 day range
 * the window is Dhaka 17 Dec 00:00 .. 24 Dec 00:00, which is UTC
 * 16 Dec 18:00 .. 23 Dec 18:00; the previous period is the 7 days before it.
 */
beforeEach(function (): void {
    Cache::flush();
    $this->travelTo(Carbon::parse('2026-12-23 10:00:00', 'UTC'));
});

/**
 * Hand-built marketplace used by the number assertions.
 *
 * @return array<string, mixed>
 */
function analyticsFixture(): array
{
    $old = '2026-01-01 00:00:00';
    $admin = User::factory()->approved()->admin()->create(['created_at' => $old]);
    $owner = User::factory()->approved()->seller()->create(['created_at' => $old, 'email' => 'owner.private@example.test', 'name' => 'Private Owner Name', 'phone' => '01711223344']);
    $buyer = User::factory()->approved()->buyer()->create(['created_at' => $old, 'email' => 'buyer.private@example.test', 'name' => 'Private Buyer Name']);

    $catA = PropertyCategory::factory()->create(['name_en' => 'Flat', 'name_bn' => 'ফ্ল্যাট']);
    $catB = PropertyCategory::factory()->create(['name_en' => 'Sublet', 'name_bn' => 'সাবলেট']);
    $d1 = District::factory()->create(['name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']);
    $u1 = Upazila::factory()->create(['district_id' => $d1->id, 'name_en' => 'Mirpur', 'name_bn' => 'মিরপুর']);
    $d2 = District::factory()->create(['name_en' => 'Sylhet', 'name_bn' => 'সিলেট']);
    $u2 = Upazila::factory()->create(['district_id' => $d2->id, 'name_en' => 'Zindabazar', 'name_bn' => 'জিন্দাবাজার']);

    $make = function (string $state, string $title, PropertyCategory $category, District $district, Upazila $upazila, string $createdAt, ?string $approvedAt) use ($owner): Property {
        return Property::factory()->{$state}()->create([
            'user_id' => $owner->id,
            'approved_by' => null,
            'category_id' => $category->id,
            'district_id' => $district->id,
            'division_id' => $district->division_id,
            'upazila_id' => $upazila->id,
            'area_id' => null,
            'title' => $title,
            'created_at' => $createdAt,
            'approved_at' => $approvedAt,
        ]);
    };

    $p1 = $make('approved', 'Alpha', $catA, $d1, $u1, '2026-12-20 18:30:00', '2026-12-20 18:30:00');
    $p2 = $make('approved', 'Beta', $catA, $d1, $u1, $old, '2026-12-12 05:00:00');
    $p3 = $make('approved', 'Gamma', $catB, $d2, $u2, $old, $old);
    $p4 = $make('pending', 'Delta', $catB, $d2, $u2, '2026-12-10 12:00:00', null);
    $p5 = $make('draft', 'Epsilon', $catA, $d1, $u1, '2026-12-22 05:00:00', null);

    $view = fn (Property $property, string $at) => PropertyView::factory()->create(['property_id' => $property->id, 'viewed_at' => $at]);

    // Current window: 5 views. 17:59 UTC is still 20 Dec in Dhaka, 18:30 UTC is 21 Dec.
    $view($p1, '2026-12-20 17:59:00');
    $view($p1, '2026-12-20 18:30:00');
    $view($p1, '2026-12-22 08:00:00');
    $view($p2, '2026-12-22 09:00:00');
    $view($p3, '2026-12-17 00:00:00');
    // Previous period: 3 views, the last one a minute before the window opens.
    $view($p1, '2026-12-10 08:00:00');
    $view($p1, '2026-12-11 08:00:00');
    $view($p2, '2026-12-16 17:59:00');
    // Not yet happened: outside both periods.
    $view($p2, '2026-12-23 18:30:00');

    Inquiry::factory()->create(['property_id' => $p1->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-21 02:00:00']);
    Inquiry::factory()->create(['property_id' => $p2->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-22 02:00:00']);
    Inquiry::factory()->create(['property_id' => $p3->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-12 02:00:00']);

    VisitRequest::factory()->accepted()->create(['property_id' => $p1->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-21 03:00:00']);
    VisitRequest::factory()->create(['property_id' => $p2->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-22 03:00:00']);
    VisitRequest::factory()->completed()->create(['property_id' => $p3->id, 'buyer_id' => $buyer->id, 'created_at' => '2026-12-10 03:00:00']);

    User::factory()->approved()->buyer()->count(2)->create(['created_at' => '2026-12-21 03:00:00']);
    User::factory()->approved()->buyer()->create(['created_at' => '2026-12-12 03:00:00']);

    SupportTicket::factory()->status(TicketStatus::Open)->create(['user_id' => $buyer->id, 'created_at' => '2026-12-22 03:00:00']);
    PropertyReport::factory()->create(['property_id' => $p1->id, 'reporter_id' => $buyer->id, 'created_at' => '2026-12-12 03:00:00']);

    return compact('admin', 'owner', 'buyer', 'p1', 'p2', 'p3', 'p4', 'p5');
}

it('sends guests to the admin login and forbids non admins', function (): void {
    $this->get('/admin/analytics')->assertRedirect('/admin/login');
    $this->get('/en/admin/analytics')->assertRedirect();

    foreach (['seller', 'buyer'] as $role) {
        $this->actingAs(User::factory()->approved()->{$role}()->create())->get('/admin/analytics')->assertForbidden();
    }

    $this->actingAs(User::factory()->admin()->suspended()->create())
        ->get('/admin/analytics')
        ->assertRedirect('/account/status');
});

it('lets an approved admin open the page in both languages', function (): void {
    $this->actingAs(User::factory()->approved()->admin()->create());

    foreach (['/admin/analytics', '/en/admin/analytics'] as $url) {
        $this->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/analytics/index')
            ->where('range', 30)
            ->where('ranges', [7, 30, 90]));
    }
});

it('falls back to thirty days for anything but 7, 30 or 90', function (mixed $query, int $expected): void {
    $this->actingAs(User::factory()->approved()->admin()->create());

    $this->get('/admin/analytics'.$query)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('range', $expected));
})->with([
    'default' => ['', 30],
    'seven' => ['?range=7', 7],
    'thirty' => ['?range=30', 30],
    'ninety' => ['?range=90', 90],
    'unsupported number' => ['?range=14', 30],
    'text' => ['?range=abc', 30],
    'array' => ['?range[]=7', 30],
    'negative' => ['?range=-7', 30],
    'padded' => ['?range=07', 30],
]);

it('reports exact counts and change against the previous period', function (): void {
    analyticsFixture();

    $kpis = AdminAnalytics::summary(7)['kpis'];

    expect($kpis['views'])->toBe(['current' => 5, 'previous' => 3, 'change' => 66.7])
        ->and($kpis['inquiries'])->toBe(['current' => 2, 'previous' => 1, 'change' => 100.0])
        ->and($kpis['listings'])->toBe(['current' => 2, 'previous' => 1, 'change' => 100.0])
        ->and($kpis['approved'])->toBe(['current' => 1, 'previous' => 1, 'change' => 0.0])
        ->and($kpis['visits'])->toBe(['current' => 2, 'previous' => 1, 'change' => 100.0])
        ->and($kpis['users'])->toBe(['current' => 2, 'previous' => 1, 'change' => 100.0])
        ->and($kpis['tickets'])->toBe(['current' => 1, 'previous' => 0, 'change' => null])
        ->and($kpis['reports'])->toBe(['current' => 0, 'previous' => 1, 'change' => -100.0]);
});

it('builds the funnel from views to accepted visits', function (): void {
    analyticsFixture();

    expect(AdminAnalytics::summary(7)['funnel'])->toBe([
        ['key' => 'views', 'count' => 5],
        ['key' => 'inquiries', 'count' => 2],
        ['key' => 'visits', 'count' => 2],
        ['key' => 'accepted', 'count' => 1],
    ]);
});

it('zero fills one point per day for every range', function (int $range): void {
    analyticsFixture();

    $series = AdminAnalytics::summary($range)['series'];

    expect(array_keys($series))->toEqualCanonicalizing(['views', 'inquiries', 'listings', 'users']);

    foreach ($series as $points) {
        expect($points)->toHaveCount($range)
            ->and($points[$range - 1]['date'])->toBe('2026-12-23')
            ->and($points[0]['date'])->toBe(now('Asia/Dhaka')->subDays($range - 1)->toDateString());
    }
})->with([7, 30, 90]);

it('buckets days in Dhaka time so 18:30 UTC belongs to the next day', function (): void {
    analyticsFixture();

    $views = collect(AdminAnalytics::summary(7)['series']['views'])->pluck('value', 'date')->all();

    expect($views)->toBe([
        '2026-12-17' => 1,
        '2026-12-18' => 0,
        '2026-12-19' => 0,
        '2026-12-20' => 1,
        '2026-12-21' => 1,
        '2026-12-22' => 2,
        '2026-12-23' => 0,
    ]);

    $listings = collect(AdminAnalytics::summary(7)['series']['listings'])->pluck('value', 'date');
    $inquiries = collect(AdminAnalytics::summary(7)['series']['inquiries'])->pluck('value', 'date');
    $users = collect(AdminAnalytics::summary(7)['series']['users'])->pluck('value', 'date');

    expect($listings['2026-12-21'])->toBe(1)
        ->and($listings['2026-12-22'])->toBe(1)
        ->and($inquiries['2026-12-21'])->toBe(1)
        ->and($inquiries['2026-12-22'])->toBe(1)
        ->and($users['2026-12-21'])->toBe(2)
        ->and(array_sum($views))->toBe(5);
});

it('moves the window to the next Dhaka day after 18:00 UTC', function (): void {
    $this->travelTo(Carbon::parse('2026-12-23 19:00:00', 'UTC'));

    $summary = AdminAnalytics::summary(7);

    expect($summary['to'])->toBe('2026-12-24')
        ->and($summary['from'])->toBe('2026-12-18')
        ->and(DhakaTime::startOfToday()->toDateString())->toBe('2026-12-24');
});

it('ranks the most viewed listings and breaks ties by id', function (): void {
    $data = analyticsFixture();

    $top = AdminAnalytics::summary(7)['top_properties'];

    expect(array_column($top, 'title'))->toBe(['Alpha', 'Beta', 'Gamma'])
        ->and(array_column($top, 'views'))->toBe([3, 1, 1])
        ->and($top[0])->toBe([
            'id' => $data['p1']->id,
            'title' => 'Alpha',
            'slug' => $data['p1']->slug,
            'status' => 'approved',
            'public' => true,
            'views' => 3,
        ]);
});

it('limits the top lists to ten and keeps admin visible drafts flagged as not public', function (): void {
    $data = analyticsFixture();

    PropertyView::factory()->create(['property_id' => $data['p4']->id, 'viewed_at' => '2026-12-22 08:00:00']);

    foreach (range(1, 12) as $i) {
        $property = Property::factory()->approved()->create([
            'user_id' => $data['owner']->id,
            'approved_by' => null,
            'created_at' => '2026-01-01 00:00:00',
        ]);
        PropertyView::factory()->count(5)->create(['property_id' => $property->id, 'viewed_at' => '2026-12-22 08:00:00']);
    }

    $top = AdminAnalytics::summary(7)['top_properties'];

    expect($top)->toHaveCount(10)
        ->and(collect($top)->every(fn (array $row): bool => $row['views'] === 5 || $row['views'] === 3))->toBeTrue();

    Cache::flush();
    $data['p4']->forceDelete();
    $data['p3']->delete();

    expect(array_column(AdminAnalytics::summary(7)['top_properties'], 'title'))->not->toContain('Gamma');
});

it('flags a pending listing as not public', function (): void {
    $data = analyticsFixture();

    PropertyView::factory()->count(9)->create(['property_id' => $data['p4']->id, 'viewed_at' => '2026-12-22 08:00:00']);

    $top = AdminAnalytics::summary(7)['top_properties'];

    expect($top[0]['title'])->toBe('Delta')
        ->and($top[0]['public'])->toBeFalse()
        ->and($top[0]['status'])->toBe('pending');
});

it('ranks locations by live listings and by views with both languages', function (): void {
    analyticsFixture();

    $locations = AdminAnalytics::summary(7)['top_locations'];

    expect($locations['listings'])->toBe([
        ['district_bn' => 'ঢাকা', 'district_en' => 'Dhaka', 'upazila_bn' => 'মিরপুর', 'upazila_en' => 'Mirpur', 'total' => 2],
        ['district_bn' => 'সিলেট', 'district_en' => 'Sylhet', 'upazila_bn' => 'জিন্দাবাজার', 'upazila_en' => 'Zindabazar', 'total' => 1],
    ])->and($locations['views'])->toBe([
        ['district_bn' => 'ঢাকা', 'district_en' => 'Dhaka', 'upazila_bn' => 'মিরপুর', 'upazila_en' => 'Mirpur', 'total' => 4],
        ['district_bn' => 'সিলেট', 'district_en' => 'Sylhet', 'upazila_bn' => 'জিন্দাবাজার', 'upazila_en' => 'Zindabazar', 'total' => 1],
    ]);
});

it('counts live listings per category and listings per status', function (): void {
    analyticsFixture();

    $summary = AdminAnalytics::summary(7);

    expect(array_column($summary['categories'], 'total', 'name_en'))->toBe(['Flat' => 2, 'Sublet' => 1])
        ->and($summary['categories'][0]['name_bn'])->toBe('ফ্ল্যাট')
        ->and($summary['statuses']['approved'])->toBe(3)
        ->and($summary['statuses']['pending'])->toBe(1)
        ->and($summary['statuses']['draft'])->toBe(1)
        ->and($summary['statuses']['rented'])->toBe(0)
        ->and(array_keys($summary['statuses']))->toEqual(array_map(fn (PropertyStatus $status): string => $status->value, PropertyStatus::cases()));
});

it('returns zeros and empty lists when nothing has happened', function (): void {
    $summary = AdminAnalytics::summary(30);

    expect($summary['kpis']['views'])->toBe(['current' => 0, 'previous' => 0, 'change' => null])
        ->and($summary['top_properties'])->toBe([])
        ->and($summary['top_locations'])->toBe(['listings' => [], 'views' => []])
        ->and($summary['categories'])->toBe([])
        ->and(array_sum(array_column($summary['series']['views'], 'value')))->toBe(0)
        ->and(array_sum(array_column($summary['funnel'], 'count')))->toBe(0);
});

it('never exposes private user data or per seller figures', function (): void {
    $data = analyticsFixture();

    $this->actingAs($data['admin']);

    $payload = json_encode(AdminAnalytics::summary(90), JSON_THROW_ON_ERROR);

    foreach (['owner.private@example.test', 'buyer.private@example.test', 'Private Owner Name', 'Private Buyer Name', '01711223344', 'contact_phone', 'email', 'seller', 'owner'] as $needle) {
        expect($payload)->not->toContain($needle);
    }

    $this->get('/admin/analytics?range=90')->assertInertia(fn (AssertableInertia $page) => $page->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded
        ->has('analytics.kpis')
        ->has('analytics.series.views', 90)
        ->has('analytics.funnel', 4)));
});

it('caches each range for five minutes and keeps ranges apart', function (): void {
    $data = analyticsFixture();

    $before = AdminAnalytics::summary(7)['kpis']['inquiries']['current'];
    $otherRange = AdminAnalytics::summary(30)['kpis']['inquiries']['current'];

    Inquiry::factory()->create(['property_id' => $data['p1']->id, 'buyer_id' => $data['buyer']->id, 'created_at' => '2026-12-22 05:00:00']);

    expect(AdminAnalytics::summary(7)['kpis']['inquiries']['current'])->toBe($before)
        ->and(Cache::has('admin.analytics.range.7'))->toBeTrue()
        ->and(Cache::has('admin.analytics.range.30'))->toBeTrue()
        ->and(Cache::has('admin.analytics.range.90'))->toBeFalse();

    $this->travelTo(now()->addMinutes(6));

    expect(AdminAnalytics::summary(7)['kpis']['inquiries']['current'])->toBe($before + 1);

    AdminAnalytics::forget();

    expect(AdminAnalytics::summary(30)['kpis']['inquiries']['current'])->toBe($otherRange + 1)
        ->and(Cache::has('admin.analytics.range.90'))->toBeFalse();
});

it('treats an unsupported range handed to the service as thirty days', function (): void {
    expect(AdminAnalytics::summary(14)['range'])->toBe(30)
        ->and(AdminAnalytics::normaliseRange('90'))->toBe(90)
        ->and(AdminAnalytics::normaliseRange(null))->toBe(30)
        ->and(AdminAnalytics::normaliseRange(['7']))->toBe(30);
});

it('uses a driver specific day expression', function (): void {
    expect(DhakaTime::dayExpression('created_at'))->toContain('created_at')
        ->and(DhakaTime::dayExpression('created_at'))->toContain('6');
});
