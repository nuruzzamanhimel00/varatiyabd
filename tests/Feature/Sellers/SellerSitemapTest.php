<?php

use App\Models\Property;
use App\Models\User;
use App\Support\SellerUrl;
use Illuminate\Support\Facades\Cache;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return list<string>
 */
function sellerSitemapLocs(): array
{
    $document = simplexml_load_string(test()->get('/sitemap.xml')->assertOk()->getContent());
    $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    return array_map(strval(...), $document->xpath('//s:url/s:loc') ?: []);
}

function sellerSitemapUrl(User $seller, string $prefix = ''): string
{
    return rtrim(config('app.url'), '/').$prefix.'/sellers/'.SellerUrl::segment($seller);
}

it('lists approved sellers with a public listing in both languages', function () {
    $seller = User::factory()->approved()->seller()->create(['name' => 'Rahim Uddin']);
    publicListing(['user_id' => $seller->id]);

    $locs = sellerSitemapLocs();

    expect($locs)->toContain(sellerSitemapUrl($seller), sellerSitemapUrl($seller, '/en'))
        ->and(sellerSitemapUrl($seller))->toEndWith('/sellers/'.$seller->id.'-rahim-uddin');
});

it('leaves out sellers without a public listing and accounts that are not public sellers', function () {
    $noListing = User::factory()->approved()->seller()->create();
    $draftOnly = User::factory()->approved()->seller()->create();
    Property::factory()->draft()->create(['user_id' => $draftOnly->id]);
    $rentedOnly = User::factory()->approved()->seller()->create();
    Property::factory()->rented()->create(['user_id' => $rentedOnly->id]);
    $suspended = User::factory()->suspended()->seller()->create();
    Property::factory()->approved()->create(['user_id' => $suspended->id]);
    $notSeller = User::factory()->approved()->buyer()->create();
    Property::factory()->approved()->create(['user_id' => $notSeller->id]);

    $locs = sellerSitemapLocs();

    foreach ([$noListing, $draftOnly, $rentedOnly, $suspended, $notSeller] as $user) {
        expect($locs)->not->toContain(sellerSitemapUrl($user), sellerSitemapUrl($user, '/en'));
    }
});

it('only submits URLs that answer 200 without redirecting', function () {
    $seller = User::factory()->approved()->seller()->create(['name' => 'নুরুজ্জামান খান']);
    publicListing(['user_id' => $seller->id]);

    $sellerLocs = array_filter(sellerSitemapLocs(), fn (string $loc): bool => str_contains($loc, '/sellers/'));

    expect($sellerLocs)->toHaveCount(2);

    foreach ($sellerLocs as $loc) {
        $this->get(parse_url($loc, PHP_URL_PATH))->assertOk();
    }
});

it('refreshes when a seller is renamed or suspended', function () {
    $seller = User::factory()->approved()->seller()->create(['name' => 'Old Name']);
    publicListing(['user_id' => $seller->id]);
    sellerSitemapLocs();

    $seller->forceFill(['name' => 'New Name'])->save();

    expect(sellerSitemapLocs())->toContain(sellerSitemapUrl($seller->fresh()))
        ->and(sellerSitemapUrl($seller->fresh()))->toContain('new-name');

    $seller->forceFill(['status' => 'suspended'])->save();

    expect(sellerSitemapLocs())->not->toContain(sellerSitemapUrl($seller->fresh()));
});

it('refreshes when a seller gets their first public listing', function () {
    $seller = User::factory()->approved()->seller()->create();
    $listing = Property::factory()->pending()->create(['user_id' => $seller->id]);

    expect(sellerSitemapLocs())->not->toContain(sellerSitemapUrl($seller));

    Cache::flush();
    $listing->forceFill(['status' => 'approved', 'published_at' => now(), 'expires_at' => now()->addDays(30)])->save();

    expect(sellerSitemapLocs())->toContain(sellerSitemapUrl($seller));
});
