<?php

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\User;
use App\Support\PropertyUrl;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

it('renders the details page at the canonical id-slug URL', function () {
    $property = publicListing(['title' => 'Bright flat in Uttara', 'monthly_rent' => 28000], images: 3);

    $response = $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();

    expect($response->inertiaProps('property.id'))->toBe($property->id)
        ->and($response->inertiaProps('property.title'))->toBe('Bright flat in Uttara')
        ->and($response->inertiaProps('property.monthly_rent'))->toBe(28000)
        ->and($response->inertiaProps('property.is_rented'))->toBeFalse()
        ->and($response->inertiaProps('property.images'))->toHaveCount(3)
        ->and($response->inertiaProps('seo.canonical'))->toEndWith("/properties/{$property->id}-{$property->slug}")
        ->and($response->inertiaProps('seo.robots'))->toBe('index,follow');
});

it('redirects a bare id or a wrong slug to the canonical URL with a 301', function (string $suffix) {
    $property = publicListing();
    $canonical = "/properties/{$property->id}-{$property->slug}";

    $this->get('/properties/'.$property->id.str_replace('{slug}', 'stale-slug', $suffix))
        ->assertStatus(301)
        ->assertRedirect($canonical);
})->with(['', '-{slug}']);

it('keeps English users in English when redirecting', function () {
    $property = publicListing();

    $this->get("/en/properties/{$property->id}")
        ->assertStatus(301)
        ->assertRedirect("/en/properties/{$property->id}-{$property->slug}");
});

it('does not redirect when the slug is already canonical', function () {
    $property = publicListing();

    $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();
});

it('never exposes contact details or owner internals', function () {
    $owner = User::factory()->approved()->seller()->adminVerified()->create([
        'name' => 'Rahim Uddin',
        'email' => 'rahim-private@example.com',
        'phone' => '01711223344',
    ]);
    $property = publicListing([
        'user_id' => $owner->id,
        'contact_phone' => '01811223344',
        'whatsapp_number' => '01911223344',
    ]);

    $response = $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();
    $json = json_encode($response->inertiaPage());

    foreach (['01711223344', '01811223344', '01911223344', 'rahim-private@example.com', 'contact_phone', 'whatsapp_number'] as $secret) {
        expect($json)->not->toContain($secret);
    }

    expect($response->inertiaProps('property.seller'))->toBe([
        'name' => 'Rahim Uddin',
        'avatar_url' => null,
        'member_since' => $owner->created_at->toIso8601String(),
        'is_verified' => true,
        'verification' => ['level' => 'admin_verified', 'is_admin_verified' => true],
        'profile_url' => '/sellers/'.$owner->id.'-rahim-uddin',
    ]);
    expect(array_keys($response->inertiaProps('property.seller')))->not->toContain('id', 'email', 'phone');
});

it('shows the seller profile picture on the listing page', function () {
    $owner = User::factory()->approved()->seller()->create(['avatar_path' => 'avatars/demo-photo.jpg']);
    $property = publicListing(['user_id' => $owner->id]);

    $seller = $this->get("/properties/{$property->id}-{$property->slug}")
        ->assertOk()
        ->inertiaProps('property.seller');

    expect($seller['avatar_url'])->toEndWith('/storage/avatars/demo-photo.jpg');
});

it('shows the localized label of a select attribute instead of its stored key', function () {
    $property = publicListing();
    $definition = PropertyAttributeDefinition::factory()->create([
        'category_id' => $property->category_id,
        'label_bn' => 'কোনমুখী',
        'label_en' => 'Facing',
        'type' => 'select',
        'options' => [
            ['value' => 'north', 'label_bn' => 'উত্তর', 'label_en' => 'North'],
            ['value' => 'south', 'label_bn' => 'দক্ষিণ', 'label_en' => 'South'],
        ],
    ]);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $definition->id, 'value' => 'north']);

    $url = '/properties/'.PropertyUrl::segment($property);

    expect($this->get('/en'.$url)->inertiaProps('property.attributes'))->toBe([['label' => 'Facing', 'value' => 'North']])
        ->and($this->get($url)->inertiaProps('property.attributes'))->toBe([['label' => 'কোনমুখী', 'value' => 'উত্তর']]);
});

it('lists coordinates, localized location names and category attributes', function () {
    $property = publicListing(['latitude' => 23.8728, 'longitude' => 90.3984]);
    $definition = PropertyAttributeDefinition::factory()->create(['category_id' => $property->category_id, 'label_bn' => 'গ্যাস', 'label_en' => 'Gas', 'type' => 'text']);
    $amenity = PropertyAttributeDefinition::factory()->create(['category_id' => $property->category_id, 'label_bn' => 'জেনারেটর', 'label_en' => 'Generator', 'type' => 'boolean']);
    $off = PropertyAttributeDefinition::factory()->create(['category_id' => $property->category_id, 'label_en' => 'Security guard', 'type' => 'boolean']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $definition->id, 'value' => 'Line gas']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $amenity->id, 'value' => '1']);
    PropertyAttribute::factory()->create(['property_id' => $property->id, 'definition_id' => $off->id, 'value' => '0']);

    $english = $this->get("/en/properties/{$property->id}-{$property->slug}")->assertOk();

    expect($english->inertiaProps('property.coordinates'))->toBe(['lat' => 23.8728, 'lng' => 90.3984])
        ->and($english->inertiaProps('property.attributes'))->toBe([['label' => 'Gas', 'value' => 'Line gas']])
        ->and($english->inertiaProps('property.amenities'))->toBe(['Generator'])
        ->and($english->inertiaProps('property.location.district'))->toBe($property->district->name_en)
        ->and($english->inertiaProps('property.category.name'))->toBe($property->category->name_en);

    $bangla = $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();

    expect($bangla->inertiaProps('property.attributes'))->toBe([['label' => 'গ্যাস', 'value' => 'Line gas']])
        ->and($bangla->inertiaProps('property.location.district'))->toBe($property->district->name_bn);
});

it('builds JSON-LD in BDT that matches the page', function () {
    $property = publicListing(['title' => 'Family flat', 'monthly_rent' => 22000, 'latitude' => 23.8, 'longitude' => 90.4], images: 2);

    $ld = $this->get("/properties/{$property->id}-{$property->slug}")->inertiaProps('seo.json_ld');

    expect($ld['@type'])->toBe('RealEstateListing')
        ->and($ld['name'])->toBe('Family flat')
        ->and($ld['offers']['price'])->toBe(22000)
        ->and($ld['offers']['priceCurrency'])->toBe('BDT')
        ->and($ld['about']['geo']['latitude'])->toBe(23.8)
        ->and($ld['image'])->toHaveCount(2);
});

it('gives each page a unique title, description and hreflang alternates', function () {
    $a = publicListing(['title' => 'Flat A']);
    $b = publicListing(['title' => 'Flat B']);

    $seoA = $this->get("/properties/{$a->id}-{$a->slug}")->inertiaProps('seo');
    $seoB = $this->get("/properties/{$b->id}-{$b->slug}")->inertiaProps('seo');

    expect($seoA['title'])->not->toBe($seoB['title'])
        ->and($seoA['title'])->toContain('Flat A')
        ->and(array_column($seoA['alternates'], 'hreflang'))->toBe(['bn', 'en', 'x-default'])
        ->and($seoA['alternates'][1]['href'])->toContain("/en/properties/{$a->id}-{$a->slug}");
});

it('returns the nearest other listings within 5 km, never itself', function () {
    $main = publicListing(['latitude' => 23.7806, 'longitude' => 90.4167]);
    $near = publicListing(['latitude' => 23.7900, 'longitude' => 90.4100]);
    $farther = publicListing(['latitude' => 23.8100, 'longitude' => 90.4100]);
    publicListing(['latitude' => 23.9500, 'longitude' => 90.4100]); // outside 5 km

    $nearby = $this->get("/properties/{$main->id}-{$main->slug}")->inertiaProps('nearby');

    expect(array_column($nearby, 'id'))->toBe([$near->id, $farther->id]);
});

it('limits nearby listings to six and falls back to the same area without coordinates', function () {
    $main = publicListing(['latitude' => null, 'longitude' => null]);
    Property::factory()->approved()->count(8)->create([
        'division_id' => $main->division_id, 'district_id' => $main->district_id,
        'upazila_id' => $main->upazila_id, 'area_id' => $main->area_id,
    ]);
    publicListing();

    $nearby = $this->get("/properties/{$main->id}-{$main->slug}")->inertiaProps('nearby');

    expect($nearby)->toHaveCount(6)
        ->and(array_column($nearby, 'id'))->not->toContain($main->id);
});

it('renders a rented listing through the show page component', function () {
    $rented = Property::factory()->rented()->create();

    $this->get("/properties/{$rented->id}-{$rented->slug}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('public/properties/show')->where('property.is_rented', true));
});

it('keeps the query string when redirecting to the canonical URL', function () {
    $property = publicListing();

    $this->get("/properties/{$property->id}?utm_source=x")
        ->assertStatus(301)
        ->assertRedirect("/properties/{$property->id}-{$property->slug}?utm_source=x");
});

it('redirects a wrong-case or inconsistent slug to the canonical URL in both languages', function (string $prefix, string $variant) {
    $property = publicListing();
    $slug = $property->slug;
    $wrong = str_replace(['{slug}', '{upper}', '{title}'], [$slug, strtoupper($slug), ucwords($slug, '-')], $variant);

    $this->get("{$prefix}/properties/{$property->id}-{$wrong}?page=2&sort=new")
        ->assertStatus(301)
        ->assertRedirect("{$prefix}/properties/{$property->id}-{$property->slug}?page=2&sort=new");
})->with([
    'bangla' => [''],
    'english' => ['/en'],
])->with([
    'upper case' => '{upper}',
    'title case' => '{title}',
    'trailing garbage' => '{slug}-extra-words',
    'trailing dash' => '{slug}-',
    'empty slug' => '',
    'unrelated slug' => 'something-else',
]);

it('serves the canonical URL, canonical tag and hreflang pair after following a redirect', function (string $prefix) {
    $property = publicListing();
    $segment = "{$property->id}-{$property->slug}";

    $response = $this->followingRedirects()->get("{$prefix}/properties/{$property->id}-".strtoupper($property->slug))->assertOk();

    expect($response->inertiaProps('seo.canonical'))->toEndWith("{$prefix}/properties/{$segment}")
        ->and(collect($response->inertiaProps('seo.alternates'))->pluck('href')->all())
        ->each->toEndWith("/properties/{$segment}");
})->with(['bangla' => [''], 'english' => ['/en']]);

it('does not turn a hidden listing into a redirect', function () {
    $pending = Property::factory()->pending()->create();

    $this->get("/properties/{$pending->id}-WRONG")->assertNotFound();
    $this->get('/properties/999999-anything')->assertNotFound();
});
