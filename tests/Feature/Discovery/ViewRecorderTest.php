<?php

use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

const BROWSER = 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36';

function viewPage(Property $property, array $headers = [], ?User $as = null): void
{
    $request = test();

    if ($as !== null) {
        $request = $request->actingAs($as);
    }

    $request->withHeaders(['User-Agent' => BROWSER, ...$headers])->get("/properties/{$property->id}-{$property->slug}")->assertOk();
}

it('records one view and increments the counter', function () {
    $property = publicListing();

    viewPage($property);

    expect(PropertyView::query()->where('property_id', $property->id)->count())->toBe(1)
        ->and($property->fresh()->views_count)->toBe(1);

    $view = PropertyView::query()->firstOrFail();
    expect($view->user_id)->toBeNull()
        ->and($view->visitor_hash)->toHaveLength(64)
        ->and($view->visitor_hash)->not->toContain('127.0.0.1');
});

it('does not touch updated_at when counting a view', function () {
    $property = publicListing(['updated_at' => now()->subDays(5)]);
    $before = $property->fresh()->updated_at;

    viewPage($property);

    expect($property->fresh()->updated_at->equalTo($before))->toBeTrue();
});

it('dedupes views per session and listing within 30 minutes', function () {
    $property = publicListing();
    $other = publicListing();

    viewPage($property);
    viewPage($property);
    viewPage($other);

    expect(PropertyView::query()->where('property_id', $property->id)->count())->toBe(1)
        ->and(PropertyView::query()->where('property_id', $other->id)->count())->toBe(1);

    $this->travel(31)->minutes();
    viewPage($property);

    expect(PropertyView::query()->where('property_id', $property->id)->count())->toBe(2)
        ->and($property->fresh()->views_count)->toBe(2);
});

it('counts a different visitor separately', function () {
    $property = publicListing();

    viewPage($property);
    $this->flushSession();
    viewPage($property, ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) AppleWebKit/605.1.15 Safari/604.1']);

    expect(PropertyView::query()->count())->toBe(2);
});

it('skips the owner, admins and bots', function () {
    $property = publicListing();

    viewPage($property, as: $property->owner);
    viewPage($property, as: User::factory()->approved()->admin()->create());
    viewPage($property, ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
    viewPage($property, ['User-Agent' => 'curl/8.4.0']);
    viewPage($property, ['User-Agent' => '']);
    viewPage($property, ['Purpose' => 'prefetch']);

    expect(PropertyView::query()->count())->toBe(0)
        ->and($property->fresh()->views_count)->toBe(0);
});

it('counts a signed-in tenant with their user id', function () {
    $property = publicListing();
    $tenant = User::factory()->approved()->buyer()->create();

    viewPage($property, as: $tenant);

    expect(PropertyView::query()->firstOrFail()->user_id)->toBe($tenant->id);
});

it('never records views of rented listings or 404 pages', function () {
    $rented = Property::factory()->rented()->create();
    $draft = Property::factory()->draft()->create();

    viewPage($rented);
    $this->withHeaders(['User-Agent' => BROWSER])->get("/properties/{$draft->id}-{$draft->slug}")->assertNotFound();

    expect(PropertyView::query()->count())->toBe(0);
});

it('never breaks the page when recording fails', function () {
    $property = publicListing();

    Schema::drop('property_views');

    viewPage($property);

    expect($property->fresh()->views_count)->toBe(0);
});

it('does not count cookie-less repeat requests from the same visitor', function () {
    $property = publicListing();

    foreach (range(1, 3) as $ignored) {
        $this->flushSession();
        viewPage($property);
    }

    expect(PropertyView::query()->where('property_id', $property->id)->count())->toBe(1);
});
