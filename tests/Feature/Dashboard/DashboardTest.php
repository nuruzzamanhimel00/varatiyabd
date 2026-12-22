<?php

use App\Enums\InquiryStatus;
use App\Enums\UserRole;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

/**
 * @param  array<string, mixed>  $attributes
 */
function sellerListing(User $seller, string $state, array $attributes = []): Property
{
    return Property::factory()->{$state}()->create([
        'user_id' => $seller->id,
        'approved_by' => null,
        ...$attributes,
    ]);
}

it('redirects guests to login and keeps unapproved accounts out', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->actingAs(User::factory()->pending()->create())->get('/dashboard')->assertRedirect('/account/status');
});

it('registers the dashboard once, behind auth and approved', function (): void {
    $route = app('router')->getRoutes()->getByName('dashboard');

    expect($route->uri())->toBe('dashboard')
        ->and($route->gatherMiddleware())->toContain('auth', 'approved');
});

it('shows a seller their own listing counts by status', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $other = User::factory()->approved()->seller()->create();

    sellerListing($seller, 'approved');
    sellerListing($seller, 'approved');
    sellerListing($seller, 'pending');
    sellerListing($seller, 'draft');
    sellerListing($seller, 'rented');
    sellerListing($seller, 'approved')->delete();
    sellerListing($other, 'approved');

    $this->actingAs($seller)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/index')
            ->where('sections', ['seller' => true, 'buyer' => false, 'admin' => false])
            ->where('buyer', null)
            ->where('seller.total_listings', 5)
            ->where('seller.status_counts.approved', 2)
            ->where('seller.status_counts.pending', 1)
            ->where('seller.status_counts.draft', 1)
            ->where('seller.status_counts.rented', 1)
            ->where('seller.status_counts.rejected', 0)
            ->missing('seller.status_counts.archived')
            ->missing('seller_stats'));
});

it('defers the seller statistics and scopes them to the seller', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $other = User::factory()->approved()->seller()->create();
    $mine = sellerListing($seller, 'approved');
    $theirs = sellerListing($other, 'approved');

    PropertyView::factory()->count(3)->create(['property_id' => $mine->id, 'viewed_at' => now()->subDays(2)]);
    PropertyView::factory()->count(2)->create(['property_id' => $mine->id, 'viewed_at' => now()->subDays(40)]);
    PropertyView::factory()->count(9)->create(['property_id' => $theirs->id, 'viewed_at' => now()]);
    Inquiry::factory()->create(['property_id' => $mine->id, 'created_at' => now()->subDays(3)]);
    Inquiry::factory()->create(['property_id' => $theirs->id]);
    Favourite::factory()->create(['property_id' => $mine->id]);

    $this->actingAs($seller)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded
                ->where('seller_stats.totals.views', 5)
                ->where('seller_stats.last_30_days.views', 3)
                ->where('seller_stats.totals.inquiries', 1)
                ->where('seller_stats.totals.favourites', 1)
                ->where('seller_stats.totals.active_listings', 1)
                ->where('seller_stats.top_properties.0.id', $mine->id)));
});

it('treats a seller without listings as new', function (): void {
    $seller = User::factory()->approved()->seller()->create();

    $this->actingAs($seller)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('seller.total_listings', 0)
            ->where('seller.attention.total', 0)
            ->where('seller.attention.items', [])
            ->where('seller.inquiries.total', 0)
            ->where('seller.inquiries.recent', []));
});

it('lists listings that need attention with the right reason', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $other = User::factory()->approved()->seller()->create();

    $rejected = sellerListing($seller, 'rejected', ['rejection_reason' => 'Photos are blurry.']);
    $changes = sellerListing($seller, 'draft', ['status' => 'changes_requested', 'rejection_reason' => 'Add the floor number.']);
    $expired = sellerListing($seller, 'expired');
    $lapsed = sellerListing($seller, 'lapsed');
    $soon = sellerListing($seller, 'approved', ['expires_at' => now()->addDays(6)]);
    sellerListing($seller, 'approved', ['expires_at' => now()->addDays(8)]);
    sellerListing($seller, 'pending');
    sellerListing($seller, 'draft');
    sellerListing($seller, 'rented');
    sellerListing($other, 'rejected');

    $response = $this->actingAs($seller)->get('/dashboard')->assertOk();

    $items = collect($response->original->getData()['page']['props']['seller']['attention']['items'])->keyBy('id');

    expect($items)->toHaveCount(5)
        ->and($items[$rejected->id]['reason'])->toBe('rejected')
        ->and($items[$rejected->id]['note'])->toBe('Photos are blurry.')
        ->and($items[$changes->id]['reason'])->toBe('changes_requested')
        ->and($items[$expired->id]['reason'])->toBe('expired')
        ->and($items[$lapsed->id]['reason'])->toBe('expired')
        ->and($items[$soon->id]['reason'])->toBe('expiring')
        ->and($items[$soon->id]['note'])->toBeNull();

    $response->assertInertia(fn (AssertableInertia $page) => $page->where('seller.attention.total', 5));
});

it('treats exactly seven days as expiring and caps the attention list', function (): void {
    $this->travelTo(now()->startOfMinute());
    $seller = User::factory()->approved()->seller()->create();

    $edge = sellerListing($seller, 'approved', ['expires_at' => now()->addDays(7)]);
    $after = sellerListing($seller, 'approved', ['expires_at' => now()->addDays(7)->addSecond()]);

    $ids = collect($this->actingAs($seller)->get('/dashboard')->original->getData()['page']['props']['seller']['attention']['items'])->pluck('id');

    expect($ids)->toContain($edge->id)->and($ids)->not->toContain($after->id);

    foreach (range(1, 12) as $unused) {
        sellerListing($seller, 'rejected');
    }

    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('seller.attention.total', 13)
        ->has('seller.attention.items', 10));
});

it('shows the latest five received inquiries without contact data', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $other = User::factory()->approved()->seller()->create();
    $property = sellerListing($seller, 'approved', ['title' => 'Uttara 2 bed flat']);
    $buyer = User::factory()->approved()->buyer()->create(['name' => 'Karim Hossain', 'email' => 'karim.secret@example.com', 'phone' => '01712345678']);

    foreach (range(1, 6) as $minutes) {
        Inquiry::factory()->create([
            'property_id' => $property->id,
            'buyer_id' => $buyer->id,
            'created_at' => now()->subMinutes(10 - $minutes),
            'status' => $minutes === 6 ? InquiryStatus::Contacted : InquiryStatus::New,
        ]);
    }
    Inquiry::factory()->create(['property_id' => sellerListing($other, 'approved')->id]);

    $response = $this->actingAs($seller)->get('/dashboard')->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->where('seller.inquiries.total', 6)
        ->where('seller.inquiries.new', 5)
        ->has('seller.inquiries.recent', 5)
        ->where('seller.inquiries.recent.0.counterpart_name', 'Karim Hossain')
        ->where('seller.inquiries.recent.0.property_title', 'Uttara 2 bed flat')
        ->where('seller.inquiries.recent.0.status', 'contacted'));

    expect($response->getContent())->not->toContain('karim.secret@example.com')->not->toContain('01712345678');
});

it('shows a buyer their favourites, sent inquiries and saved preview only', function (): void {
    $buyer = User::factory()->approved()->buyer()->create();
    $owner = User::factory()->approved()->seller()->create(['name' => 'Rahim Uddin']);

    $visible = sellerListing($owner, 'approved', ['title' => 'Dhanmondi flat']);
    $pending = sellerListing($owner, 'pending');
    $others = sellerListing($owner, 'approved');

    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $visible->id]);
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $pending->id]);
    Favourite::factory()->create(['property_id' => $others->id]);
    Inquiry::factory()->create(['property_id' => $visible->id, 'buyer_id' => $buyer->id]);
    Inquiry::factory()->create(['property_id' => $others->id]);

    $this->actingAs($buyer)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections', ['seller' => false, 'buyer' => true, 'admin' => false])
            ->where('seller', null)
            ->missing('seller_stats')
            ->where('buyer.favourites_count', 2)
            ->has('buyer.saved', 1)
            ->where('buyer.saved.0.id', $visible->id)
            ->where('buyer.inquiries.total', 1)
            ->where('buyer.inquiries.recent.0.counterpart_name', 'Rahim Uddin')
            ->where('buyer.inquiries.recent.0.property_title', 'Dhanmondi flat'));
});

it('caps the saved preview at four visible listings', function (): void {
    $buyer = User::factory()->approved()->buyer()->create();
    $owner = User::factory()->approved()->seller()->create();

    foreach (range(1, 6) as $unused) {
        Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => sellerListing($owner, 'approved')->id]);
    }

    $this->actingAs($buyer)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('buyer.favourites_count', 6)
        ->has('buyer.saved', 4));
});

it('shows both sections to someone who is seller and buyer', function (): void {
    $user = User::factory()->approved()->seller()->create();
    $user->assignRole(UserRole::Buyer);

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections', ['seller' => true, 'buyer' => true, 'admin' => false])
            ->has('seller')
            ->has('buyer'));
});

it('lets an admin open the dashboard and points them to the overview', function (): void {
    $admin = User::factory()->approved()->admin()->create();

    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections', ['seller' => false, 'buyer' => true, 'admin' => true]));
});

it('serves the english dashboard too', function (): void {
    $this->actingAs(User::factory()->approved()->buyer()->create())->get('/en/dashboard')->assertOk();
});

it('lands admins on the overview and everyone else on the dashboard after login', function (): void {
    $admin = User::factory()->approved()->admin()->create();
    $seller = User::factory()->approved()->seller()->create();
    $pending = User::factory()->pending()->create();

    expect($admin->landingRouteName())->toBe('admin.dashboard')
        ->and($seller->landingRouteName())->toBe('dashboard')
        ->and($pending->landingRouteName())->toBe('account.status');

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
});

it('keeps the dashboard query count flat as data grows', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $user = User::factory()->approved()->seller()->create();
    $user->assignRole(UserRole::Buyer);

    $measure = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->loadDeferredProps(fn (AssertableInertia $reloaded) => $reloaded->has('seller_stats')));
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $populate = function (int $rows) use ($seller, $user): void {
        foreach (range(1, $rows) as $unused) {
            $mine = sellerListing($user, 'rejected');
            Inquiry::factory()->create(['property_id' => $mine->id]);
            PropertyView::factory()->create(['property_id' => $mine->id]);
            $theirs = sellerListing($seller, 'approved');
            Favourite::factory()->create(['user_id' => $user->id, 'property_id' => $theirs->id]);
            Inquiry::factory()->create(['property_id' => $theirs->id, 'buyer_id' => $user->id]);
        }
    };

    $populate(5);
    $small = $measure();
    $populate(10);
    $large = $measure();

    expect($large)->toBeLessThanOrEqual($small)->and($large)->toBeLessThan(50);
});
