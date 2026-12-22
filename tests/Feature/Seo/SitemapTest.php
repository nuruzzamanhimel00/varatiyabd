<?php

use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Services\Seo\Sitemap;
use App\Services\Seo\StaticPages;
use Illuminate\Support\Facades\Cache;

require_once __DIR__.'/../Discovery/helpers.php';

/**
 * @return list<string>
 */
function seoSitemapLocs(string $xml): array
{
    $document = simplexml_load_string($xml);

    expect($document)->not->toBeFalse();

    $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    return array_map(strval(...), $document->xpath('//s:url/s:loc') ?: []);
}

function seoAppUrl(string $path = ''): string
{
    return rtrim(config('app.url'), '/').$path;
}

it('serves valid xml with the static pages, home, list and map', function () {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toStartWith('application/xml');
    $response->assertHeaderMissing('Set-Cookie');

    $locs = seoSitemapLocs($response->getContent());

    expect($locs)->toContain(seoAppUrl('/'), seoAppUrl('/en'), seoAppUrl('/properties'), seoAppUrl('/en/properties'), seoAppUrl('/map-search'));

    foreach (array_keys(StaticPages::all()) as $slug) {
        expect($locs)->toContain(seoAppUrl("/{$slug}"), seoAppUrl("/en/{$slug}"));
    }
});

it('lists only publicly visible properties, in both languages', function () {
    $visible = publicListing();
    $draft = Property::factory()->draft()->create();
    $pending = Property::factory()->pending()->create();
    $rented = Property::factory()->rented()->create();
    $expired = Property::factory()->expired()->create();
    $lapsed = Property::factory()->lapsed()->create();
    $suspendedOwner = Property::factory()->approved()->create(['user_id' => User::factory()->suspended()]);

    $locs = seoSitemapLocs($this->get('/sitemap.xml')->getContent());
    $segment = fn (Property $property): string => $property->id.'-'.$property->slug;

    expect($locs)->toContain(seoAppUrl('/properties/'.$segment($visible)), seoAppUrl('/en/properties/'.$segment($visible)));

    foreach ([$draft, $pending, $rented, $expired, $lapsed, $suspendedOwner] as $hidden) {
        expect(implode("\n", $locs))->not->toContain('/properties/'.$hidden->id.'-');
    }
});

it('adds hreflang alternates and lastmod to every url', function () {
    $property = publicListing();

    $document = simplexml_load_string($this->get('/sitemap.xml')->getContent());
    $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $document->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');

    $segment = $property->id.'-'.$property->slug;
    $urls = $document->xpath("//s:url[s:loc='".seoAppUrl('/en/properties/'.$segment)."']");

    expect($urls)->toHaveCount(1);

    $url = $urls[0];
    $url->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');
    $alternates = [];

    foreach ($url->xpath('x:link') as $link) {
        $alternates[(string) $link['hreflang']] = (string) $link['href'];
    }

    expect($alternates)->toBe([
        'bn' => seoAppUrl('/properties/'.$segment),
        'en' => seoAppUrl('/en/properties/'.$segment),
        'x-default' => seoAppUrl('/properties/'.$segment),
    ])->and((string) $url->children('http://www.sitemaps.org/schemas/sitemap/0.9')->lastmod)->not->toBe('');
});

it('includes active categories and only locations with a public listing', function () {
    $inactive = PropertyCategory::factory()->inactive()->create();
    $empty = PropertyCategory::factory()->create();
    $listing = publicListing();
    $active = $listing->category;
    $hidden = Property::factory()->pending()->create();

    $locs = seoSitemapLocs($this->get('/sitemap.xml')->getContent());

    expect($locs)->toContain(seoAppUrl("/category/{$active->slug}"), seoAppUrl("/en/category/{$active->slug}"))
        ->and($locs)->not->toContain(seoAppUrl("/category/{$inactive->slug}"))
        ->and($locs)->not->toContain(seoAppUrl("/category/{$empty->slug}"))
        ->and($locs)->toContain(
            seoAppUrl("/location/district/{$listing->district->slug}"),
            seoAppUrl("/location/division/{$listing->division->slug}"),
            seoAppUrl("/location/area/{$listing->area->slug}"),
            seoAppUrl("/en/location/upazila/{$listing->upazila->slug}"),
        )
        ->and($locs)->not->toContain(seoAppUrl("/location/district/{$hidden->district->slug}"));
});

it('skips locations that were deactivated', function () {
    $listing = publicListing();
    $listing->district->forceFill(['is_active' => false])->save();

    $locs = seoSitemapLocs($this->get('/sitemap.xml')->getContent());

    expect($locs)->not->toContain(seoAppUrl("/location/district/{$listing->district->slug}"))
        ->and($locs)->toContain(seoAppUrl("/location/division/{$listing->division->slug}"));
});

it('never writes titles or free text into the sitemap', function () {
    $property = publicListing(['title' => 'Cozy & <b>bright</b> flat "near" park', 'description' => 'secret description text']);

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->not->toContain('Cozy')->not->toContain('secret description')
        ->and(seoSitemapLocs($xml))->toContain(seoAppUrl('/properties/'.$property->id.'-'.$property->slug));
});

it('keeps the xml valid when a slug contains characters that need escaping', function () {
    $property = publicListing();
    $property->forceFill(['slug' => 'a&b<c>"d\'e'])->save();

    $xml = $this->get('/sitemap.xml')->getContent();

    expect(simplexml_load_string($xml))->not->toBeFalse()
        ->and($xml)->not->toContain('a&b<c>');
});

it('splits into an index and parts past the url limit', function () {
    publicListing();
    publicListing();
    publicListing();

    app()->bind(Sitemap::class, fn (): Sitemap => new Sitemap(maxUrls: 12));

    $index = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());

    expect($index->getName())->toBe('sitemapindex');

    $parts = array_map(strval(...), (array) $index->children()->sitemap->loc ?: []);
    $all = [];
    $partCount = count($index->sitemap);

    expect($partCount)->toBeGreaterThan(1);

    for ($number = 1; $number <= $partCount; $number++) {
        $part = $this->get("/sitemap-{$number}.xml")->assertOk()->getContent();
        $locs = seoSitemapLocs($part);

        expect(count($locs))->toBeLessThanOrEqual(12);

        $all = [...$all, ...$locs];
    }

    expect($all)->toHaveCount(count(array_unique($all)))
        ->and($all)->toContain(seoAppUrl('/'))
        ->and(count(array_filter($all, fn (string $loc): bool => str_contains($loc, '/properties/'))))->toBe(6);

    $this->get('/sitemap-'.($partCount + 1).'.xml')->assertNotFound();
});

it('returns 404 for sitemap parts when the sitemap is not split', function () {
    $this->get('/sitemap-1.xml')->assertNotFound();
});

it('caches the sitemap for 15 minutes', function () {
    $first = publicListing();
    $before = seoSitemapLocs($this->get('/sitemap.xml')->getContent());

    $second = publicListing();
    $cached = seoSitemapLocs($this->get('/sitemap.xml')->getContent());

    expect($cached)->toBe($before)
        ->and(implode("\n", $cached))->toContain('/properties/'.$first->id.'-')
        ->and(implode("\n", $cached))->not->toContain('/properties/'.$second->id.'-');

    $this->travel(16)->minutes();

    expect(implode("\n", seoSitemapLocs($this->get('/sitemap.xml')->getContent())))->toContain('/properties/'.$second->id.'-');

    Cache::flush();
});

it('uses a constant number of queries per sitemap regardless of listing count', function () {
    publicListing();
    Cache::flush();

    DB::enableQueryLog();
    $this->get('/sitemap.xml')->assertOk();
    $small = count(DB::getQueryLog());
    DB::flushQueryLog();

    foreach (range(1, 6) as $ignored) {
        publicListing();
    }

    Cache::flush();
    DB::flushQueryLog();
    $this->get('/sitemap.xml')->assertOk();

    expect(count(DB::getQueryLog()))->toBe($small);
});

it('is not duplicated under /en', function () {
    $this->get('/en/sitemap.xml')->assertNotFound();
});
