<?php

use App\Models\Property;
use App\Models\User;
use App\Services\Seo\SeoData;
use App\Support\PropertyUrl;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

function seoAppBase(): string
{
    return rtrim(config('app.url'), '/');
}

it('renders canonical, hreflang and Open Graph tags in the server HTML of the home page', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<html lang="bn"')
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase().'/">')
        ->toContain('<link data-inertia="alternate-bn" rel="alternate" hreflang="bn" href="'.seoAppBase().'/">')
        ->toContain('<link data-inertia="alternate-en" rel="alternate" hreflang="en" href="'.seoAppBase().'/en">')
        ->toContain('<link data-inertia="alternate-x-default" rel="alternate" hreflang="x-default" href="'.seoAppBase().'/">')
        ->toContain('<meta data-inertia="robots" name="robots" content="index,follow">')
        ->toContain('property="og:type" content="website"')
        ->toContain('property="og:url" content="'.seoAppBase().'/"')
        ->toContain('<meta data-inertia="og:locale" property="og:locale" content="bn_BD">')
        ->toContain('property="og:locale:alternate" content="en_US"')
        ->toContain('name="twitter:card" content="summary"')
        ->toContain('name="twitter:title"')
        ->toContain('name="twitter:description"')
        ->toContain('application/ld+json');
});

it('renders the English page with lang en and the English canonical', function () {
    $html = $this->get('/en')->assertOk()->getContent();

    expect($html)
        ->toContain('<html lang="en"')
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase().'/en">')
        ->toContain('<meta data-inertia="og:locale" property="og:locale" content="en_US">')
        ->toContain('property="og:locale:alternate" content="bn_BD"');
});

it('pairs /path with /en/path on every public page', function (string $path, string $english) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->toContain('hreflang="bn" href="'.seoAppBase().$path.'"')
        ->toContain('hreflang="en" href="'.seoAppBase().$english.'"')
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase().$path.'">');
})->with([
    ['/properties', '/en/properties'],
    ['/map-search', '/en/map-search'],
    ['/about', '/en/about'],
    ['/safety', '/en/safety'],
]);

it('puts the listing image and structured data in the details page head', function () {
    $property = publicListing(['title' => 'Bright flat </script><script>alert(1)</script>']);
    $segment = $property->id.'-'.$property->slug;

    $html = $this->get("/properties/{$segment}")->assertOk()->getContent();

    expect($html)
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase()."/properties/{$segment}\">")
        ->toContain('property="og:type" content="article"')
        ->toContain('property="og:image"')
        ->toContain('name="twitter:card" content="summary_large_image"')
        ->toContain('name="twitter:image"')
        ->not->toContain('</script><script>alert(1)')
        ->toContain('\u003C/script\u003E');
});

it('marks a rented listing noindex', function () {
    $property = Property::factory()->rented()->withImages(1)->create();

    $this->get('/properties/'.$property->id.'-'.$property->slug)->assertOk()
        ->assertSee('<meta data-inertia="robots" name="robots" content="noindex,follow">', false);
});

it('marks a filtered list page noindex and keeps the paginated canonical', function () {
    publicListing();

    $this->get('/properties?q=flat')->assertOk()
        ->assertSee('content="noindex,follow"', false);
});

it('gives private pages noindex,nofollow and no canonical', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->toContain('<meta id="seo-default-robots" name="robots" content="noindex,nofollow">')
        ->not->toContain('rel="canonical"')
        ->not->toContain('hreflang');
})->with(['/login', '/register', '/forgot-password', '/admin/login', '/en/login']);

it('gives signed-in dashboard and admin pages noindex,nofollow', function () {
    $this->actingAs(User::factory()->approved()->seller()->create())
        ->get('/dashboard')->assertOk()
        ->assertSee('<meta id="seo-default-robots" name="robots" content="noindex,nofollow">', false);

    $this->actingAs(User::factory()->approved()->admin()->create())
        ->get('/admin/users')->assertOk()
        ->assertSee('<meta id="seo-default-robots" name="robots" content="noindex,nofollow">', false);
});

it('builds absolute urls from app.url, not the request host', function () {
    config(['app.url' => 'https://varatiya.example']);
    app()->setLocale('bn');

    $seo = SeoData::make('Title', 'Description', 'properties.index', query: ['page' => 2]);

    expect($seo['canonical'])->toBe('https://varatiya.example/properties?page=2')
        ->and(collect($seo['alternates'])->pluck('href', 'hreflang')->all())->toBe([
            'bn' => 'https://varatiya.example/properties?page=2',
            'en' => 'https://varatiya.example/en/properties?page=2',
            'x-default' => 'https://varatiya.example/properties?page=2',
        ])
        ->and($seo['robots'])->toBe('index,follow')
        ->and(SeoData::make('T', 'D', 'home', noindex: true, nofollow: true)['robots'])->toBe('noindex,nofollow')
        ->and(SeoData::make('T', 'D', 'home', image: '/storage/a.jpg')['image'])->toBe('https://varatiya.example/storage/a.jpg')
        ->and(SeoData::make('T', 'D', 'home', image: 'https://cdn.example/a.jpg')['image'])->toBe('https://cdn.example/a.jpg');
});

it('escapes titles and descriptions in the server head', function () {
    $property = publicListing(['title' => 'A "quoted" <b>flat</b> & more']);

    $html = $this->get('/properties/'.$property->id.'-'.$property->slug)->assertOk()->getContent();

    expect($html)->not->toContain('<b>flat</b>')
        ->and($html)->toContain('&lt;b&gt;flat&lt;/b&gt;');
});

it('marks a list page past the last page as noindex', function () {
    publicListing();

    $this->get('/properties?page=999')
        ->assertOk()
        ->assertSee('<meta data-inertia="robots" name="robots" content="noindex,follow">', false);
});

it('builds JSON-LD URLs from the configured app URL, not the request host', function () {
    $listing = publicListing();
    config(['app.url' => 'https://varatiyabd.example']);

    $html = $this->get('http://other-host.test/properties/'.PropertyUrl::segment($listing))->getContent();

    expect($html)->toContain('varatiyabd.example')->not->toContain('other-host.test/properties');
});

it('renders self-referencing canonical and the hreflang pair in the details page HTML for both languages', function (string $prefix, string $lang) {
    $property = publicListing();
    $segment = $property->id.'-'.$property->slug;

    $html = $this->get("{$prefix}/properties/{$segment}")->assertOk()->getContent();

    expect($html)
        ->toContain('<html lang="'.$lang.'"')
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase()."{$prefix}/properties/{$segment}\">")
        ->toContain('hreflang="bn" href="'.seoAppBase()."/properties/{$segment}\"")
        ->toContain('hreflang="en" href="'.seoAppBase()."/en/properties/{$segment}\"")
        ->toContain('hreflang="x-default" href="'.seoAppBase()."/properties/{$segment}\"")
        ->toContain('content="index,follow"');
})->with([['', 'bn'], ['/en', 'en']]);

it('keeps the canonical on the id-slug URL for a rented listing viewed with a stale slug', function () {
    $property = Property::factory()->rented()->withImages(1)->create();
    $segment = $property->id.'-'.$property->slug;

    $html = $this->followingRedirects()->get("/properties/{$property->id}-OLD")->assertOk()->getContent();

    expect($html)
        ->toContain('rel="canonical" href="'.seoAppBase()."/properties/{$segment}\"")
        ->toContain('content="noindex,follow"');
});

it('gives the English list page its own canonical and the hreflang pair', function () {
    $html = $this->get('/en/properties')->assertOk()->getContent();

    expect($html)
        ->toContain('<link data-inertia="canonical" rel="canonical" href="'.seoAppBase().'/en/properties">')
        ->toContain('hreflang="bn" href="'.seoAppBase().'/properties"')
        ->toContain('hreflang="en" href="'.seoAppBase().'/en/properties"');
});
