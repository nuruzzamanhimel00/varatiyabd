<?php

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\VerificationLevel;
use App\Models\Property;
use App\Models\User;
use App\Support\SellerUrl;
use Inertia\Testing\AssertableInertia;

require_once __DIR__.'/../Discovery/helpers.php';

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function profileSeller(array $attributes = []): User
{
    return User::factory()->approved()->seller()->create(['name' => 'Rahim Uddin', ...$attributes]);
}

function profileUrl(User $seller, string $prefix = ''): string
{
    return $prefix.'/sellers/'.SellerUrl::segment($seller);
}

it('renders the profile at the canonical id-slug URL', function () {
    $seller = profileSeller(['bio' => "Landlord in Uttara.\nCall via listings."]);
    publicListing(['user_id' => $seller->id]);

    $response = $this->get(profileUrl($seller))->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('public/seller')
        ->where('seller.name', 'Rahim Uddin')
        ->where('seller.bio', "Landlord in Uttara.\nCall via listings.")
        ->where('seller.member_since', $seller->created_at->toIso8601String())
        ->where('seller.active_count', 1)
        ->where('seller.previous_count', 0)
        ->where('seller.avatar_url', null)
        ->where('seller.verification.level', 'email_verified')
        ->where('seller.url', '/sellers/'.$seller->id.'-rahim-uddin')
        ->has('listings.data', 1));
});

it('transliterates Bangla names into the slug and falls back to the bare id', function () {
    $bangla = profileSeller(['name' => 'নুরুজ্জামান খান']);
    $emoji = profileSeller(['name' => '🏠']);

    expect(SellerUrl::segment($bangla))->toBe($bangla->id.'-nurujjaman-khan')
        ->and(SellerUrl::segment($emoji))->toBe((string) $emoji->id);

    $this->get('/sellers/'.$emoji->id)->assertOk();
});

it('redirects a bare id or a wrong slug to the canonical URL with a 301', function (string $suffix) {
    $seller = profileSeller();

    $this->get('/sellers/'.$seller->id.str_replace('{slug}', 'stale-name', $suffix))
        ->assertStatus(301)
        ->assertRedirect('/sellers/'.$seller->id.'-rahim-uddin');
})->with(['', '-{slug}']);

it('keeps English users in English and the query string when redirecting', function () {
    $seller = profileSeller();

    $this->get("/en/sellers/{$seller->id}?page=2")
        ->assertStatus(301)
        ->assertRedirect("/en/sellers/{$seller->id}-rahim-uddin?page=2");
});

it('does not redirect when the slug is canonical', function () {
    $seller = profileSeller();

    $this->get(profileUrl($seller))->assertOk();
    $this->get(profileUrl($seller, '/en'))->assertOk();
});

it('answers 404 for malformed segments and unknown sellers', function (string $segment) {
    $this->get('/sellers/'.$segment)->assertNotFound();
})->with(['abc', '0', '0-name', '99999999', '-5']);

it('has a public profile only for approved accounts with the seller role', function (string $state) {
    $user = match ($state) {
        'pending' => User::factory()->pending()->seller()->create(),
        'rejected' => User::factory()->rejected()->seller()->create(),
        'suspended' => User::factory()->suspended()->seller()->create(),
        'blocked' => User::factory()->blocked()->seller()->create(),
        'buyer only' => User::factory()->approved()->buyer()->create(),
        'admin only' => User::factory()->approved()->admin()->create(),
        'no role' => User::factory()->approved()->create(),
    };

    $this->get(profileUrl($user))->assertNotFound();
    $this->get(profileUrl($user, '/en'))->assertNotFound();
})->with(['pending', 'rejected', 'suspended', 'blocked', 'buyer only', 'admin only', 'no role']);

it('keeps the profile of a seller who also holds the buyer role', function () {
    $seller = profileSeller();
    $seller->assignRole(UserRole::Buyer);

    $this->get(profileUrl($seller))->assertOk();
});

it('renders an empty, noindex profile for a seller without listings', function () {
    $seller = profileSeller();

    $this->get(profileUrl($seller))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('listings.data', 0)
        ->where('seller.active_count', 0)
        ->where('previous', [])
        ->where('seo.robots', 'noindex,follow'));
});

it('lists only publicly visible listings as active', function () {
    $seller = profileSeller();
    $visible = publicListing(['user_id' => $seller->id]);

    Property::factory()->draft()->create(['user_id' => $seller->id]);
    Property::factory()->pending()->create(['user_id' => $seller->id]);
    Property::factory()->rejected()->create(['user_id' => $seller->id]);
    Property::factory()->rented()->create(['user_id' => $seller->id]);
    Property::factory()->expired()->create(['user_id' => $seller->id]);
    Property::factory()->lapsed()->create(['user_id' => $seller->id]);
    Property::factory()->approved()->create(['status' => PropertyStatus::Archived]);
    Property::factory()->approved()->create(['status' => PropertyStatus::ChangesRequested, 'user_id' => $seller->id]);
    $other = publicListing();

    $response = $this->get(profileUrl($seller))->assertOk();

    expect(listedIds($response, 'listings.data'))->toBe([$visible->id])
        ->and(listedIds($response, 'listings.data'))->not->toContain($other->id)
        ->and($response->inertiaProps('seller.active_count'))->toBe(1);
});

it('shows rented, expired and lapsed listings as previous and never drafts, pending or rejected', function () {
    $seller = profileSeller();
    publicListing(['user_id' => $seller->id]);

    $rented = Property::factory()->rented()->create(['user_id' => $seller->id, 'title' => 'Rented flat']);
    $expired = Property::factory()->expired()->create(['user_id' => $seller->id, 'title' => 'Expired flat']);
    $lapsed = Property::factory()->lapsed()->create(['user_id' => $seller->id, 'title' => 'Lapsed flat']);

    foreach (['draft', 'pending', 'rejected'] as $state) {
        Property::factory()->{$state}()->create(['user_id' => $seller->id, 'title' => "Hidden {$state}"]);
    }

    Property::factory()->rented()->create(['title' => 'Someone elses rented flat']);

    $response = $this->get(profileUrl($seller))->assertOk();
    $previous = collect($response->inertiaProps('previous'));

    expect($previous->pluck('id')->sort()->values()->all())->toBe(collect([$rented->id, $expired->id, $lapsed->id])->sort()->values()->all())
        ->and($previous->firstWhere('id', $rented->id)['status'])->toBe('rented')
        ->and($previous->firstWhere('id', $expired->id)['status'])->toBe('expired')
        ->and($previous->firstWhere('id', $lapsed->id)['status'])->toBe('expired')
        ->and($response->inertiaProps('seller.previous_count'))->toBe(3)
        ->and(array_keys($previous->first()))->toBe(['id', 'title', 'category_name', 'location_label', 'monthly_rent', 'status']);

    $html = $response->getContent();

    foreach (['Hidden draft', 'Hidden pending', 'Hidden rejected', 'Someone elses'] as $secret) {
        expect($html)->not->toContain($secret);
    }
});

it('caps the previous listings but counts all of them', function () {
    $seller = profileSeller();
    Property::factory()->count(14)->rented()->create(['user_id' => $seller->id]);

    $response = $this->get(profileUrl($seller))->assertOk();

    expect($response->inertiaProps('previous'))->toHaveCount(12)
        ->and($response->inertiaProps('seller.previous_count'))->toBe(14);
});

it('does not show listings of a seller who is no longer approved', function () {
    $seller = profileSeller();
    publicListing(['user_id' => $seller->id]);
    $seller->forceFill(['status' => 'suspended'])->save();

    $this->get(profileUrl($seller))->assertNotFound();
});

it('paginates the active listings', function () {
    $seller = profileSeller();
    $perPage = (int) config('varatiya.search.per_page', 12);

    Property::factory()->count($perPage + 3)->approved()->create(['user_id' => $seller->id]);

    $first = $this->get(profileUrl($seller))->assertOk();

    expect($first->inertiaProps('listings.data'))->toHaveCount($perPage)
        ->and($first->inertiaProps('listings.total'))->toBe($perPage + 3)
        ->and($first->inertiaProps('seller.active_count'))->toBe($perPage + 3);

    $second = $this->get(profileUrl($seller).'?page=2')->assertOk();

    expect($second->inertiaProps('listings.data'))->toHaveCount(3)
        ->and($second->inertiaProps('seo.canonical'))->toEndWith(SellerUrl::segment($seller).'?page=2')
        ->and($second->inertiaProps('seo.robots'))->toBe('index,follow')
        ->and(array_intersect(listedIds($first, 'listings.data'), listedIds($second, 'listings.data')))->toBe([]);

    $this->get(profileUrl($seller).'?page=9')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->has('listings.data', 0)->where('seo.robots', 'noindex,follow'));
});

it('never exposes email, phone or contact numbers in the props or the HTML', function () {
    $seller = profileSeller([
        'email' => 'rahim-private@example.com',
        'phone' => '01711223344',
        'address' => 'Secret Road 9, Dhaka',
    ]);
    publicListing(['user_id' => $seller->id, 'contact_phone' => '01811223344', 'whatsapp_number' => '01911223344']);
    Property::factory()->rented()->create(['user_id' => $seller->id, 'contact_phone' => '01611223344']);

    $response = $this->get(profileUrl($seller))->assertOk();
    $everything = json_encode($response->inertiaPage()).$response->getContent();

    foreach (['rahim-private@example.com', '01711223344', '01811223344', '01911223344', '01611223344', 'Secret Road', 'contact_phone', 'whatsapp_number'] as $secret) {
        expect($everything)->not->toContain($secret);
    }

    expect(array_keys($response->inertiaProps('seller')))->toBe(['name', 'bio', 'avatar_url', 'member_since', 'verification', 'active_count', 'previous_count', 'url'])
        ->and($response->inertiaProps('seller.verification'))->toBe(['level' => 'email_verified', 'is_admin_verified' => false]);
});

it('exposes the avatar url when the seller has a picture', function () {
    $seller = profileSeller(['avatar_path' => 'avatars/pic.jpg']);
    publicListing(['user_id' => $seller->id]);

    $response = $this->get(profileUrl($seller))->assertOk();

    expect($response->inertiaProps('seller.avatar_url'))->toEndWith('avatars/pic.jpg')
        ->and($response->inertiaProps('seo.image'))->toEndWith('avatars/pic.jpg');
});

it('derives the single highest verification level', function (array $columns, VerificationLevel $expected) {
    $user = User::factory()->make($columns);

    expect(VerificationLevel::forUser($user))->toBe($expected);
})->with([
    'nothing' => [['email_verified_at' => null, 'phone_verified_at' => null, 'admin_verified_at' => null], VerificationLevel::Unverified],
    'email' => [['email_verified_at' => now(), 'phone_verified_at' => null, 'admin_verified_at' => null], VerificationLevel::EmailVerified],
    'phone beats email' => [['email_verified_at' => now(), 'phone_verified_at' => now(), 'admin_verified_at' => null], VerificationLevel::PhoneVerified],
    'phone only' => [['email_verified_at' => null, 'phone_verified_at' => now(), 'admin_verified_at' => null], VerificationLevel::PhoneVerified],
    'admin beats all' => [['email_verified_at' => now(), 'phone_verified_at' => now(), 'admin_verified_at' => now()], VerificationLevel::AdminVerified],
    'admin only' => [['email_verified_at' => null, 'phone_verified_at' => null, 'admin_verified_at' => now()], VerificationLevel::AdminVerified],
]);

it('ranks the levels from unverified to admin verified', function () {
    $ranks = array_map(fn (VerificationLevel $level): int => $level->rank(), VerificationLevel::cases());

    expect($ranks)->toBe([0, 1, 2, 3]);
});

it('reports the verification level on the page', function (array $columns, string $level) {
    $seller = profileSeller($columns);

    expect($this->get(profileUrl($seller))->inertiaProps('seller.verification.level'))->toBe($level);
})->with([
    'unverified' => [['email_verified_at' => null], 'unverified'],
    'email' => [['email_verified_at' => now()], 'email_verified'],
    'phone' => [['phone_verified_at' => now()], 'phone_verified'],
    'admin' => [['admin_verified_at' => now()], 'admin_verified'],
]);

it('sets unique SEO, canonical and hreflang for each language', function () {
    $seller = profileSeller();
    publicListing(['user_id' => $seller->id]);
    $segment = SellerUrl::segment($seller);
    $base = rtrim(config('app.url'), '/');

    $bangla = $this->get(profileUrl($seller))->assertOk();
    $english = $this->get(profileUrl($seller, '/en'))->assertOk();

    expect($bangla->inertiaProps('seo.canonical'))->toBe("{$base}/sellers/{$segment}")
        ->and($english->inertiaProps('seo.canonical'))->toBe("{$base}/en/sellers/{$segment}")
        ->and($bangla->inertiaProps('seo.robots'))->toBe('index,follow')
        ->and($bangla->inertiaProps('seo.title'))->toContain('Rahim Uddin')
        ->and($english->inertiaProps('seo.title'))->toBe('Rahim Uddin - seller profile')
        ->and($bangla->inertiaProps('seo.title'))->not->toBe($english->inertiaProps('seo.title'))
        ->and($english->inertiaProps('seo.description'))->toContain('Rahim Uddin')->toContain('1 active')
        ->and($bangla->inertiaProps('seo.alternates'))->toBe([
            ['hreflang' => 'bn', 'href' => "{$base}/sellers/{$segment}"],
            ['hreflang' => 'en', 'href' => "{$base}/en/sellers/{$segment}"],
            ['hreflang' => 'x-default', 'href' => "{$base}/sellers/{$segment}"],
        ]);

    $html = $english->getContent();

    expect($html)->toContain('rel="canonical" href="'."{$base}/en/sellers/{$segment}".'"')
        ->and($html)->toContain('hreflang="x-default"');
});

it('emits ProfilePage structured data without email or phone', function () {
    $seller = profileSeller(['bio' => 'Landlord in Uttara.', 'email' => 'private-seller@example.com', 'phone' => '01755443322']);
    publicListing(['user_id' => $seller->id]);

    $response = $this->get(profileUrl($seller, '/en'))->assertOk();
    $jsonLd = $response->inertiaProps('seo.json_ld');

    expect($jsonLd['@type'])->toBe('ProfilePage')
        ->and($jsonLd['mainEntity']['@type'])->toBe('Person')
        ->and($jsonLd['mainEntity']['name'])->toBe('Rahim Uddin')
        ->and($jsonLd['mainEntity']['description'])->toBe('Landlord in Uttara.')
        ->and($jsonLd['url'])->toBe(rtrim(config('app.url'), '/').'/en/sellers/'.SellerUrl::segment($seller));

    $encoded = json_encode($jsonLd);

    expect($encoded)->not->toContain('private-seller@example.com')->not->toContain('01755443322');
});

it('marks a profile noindex only when the seller has no public listing', function () {
    $withListing = profileSeller();
    publicListing(['user_id' => $withListing->id]);
    $onlyPrevious = profileSeller();
    Property::factory()->rented()->create(['user_id' => $onlyPrevious->id]);

    expect($this->get(profileUrl($withListing))->inertiaProps('seo.robots'))->toBe('index,follow')
        ->and($this->get(profileUrl($onlyPrevious))->inertiaProps('seo.robots'))->toBe('noindex,follow')
        ->and($this->get(profileUrl($onlyPrevious, '/en'))->inertiaProps('seo.description'))->toContain('no active rental listings');
});

it('links the details page seller card to the profile', function () {
    $seller = profileSeller();
    $property = publicListing(['user_id' => $seller->id]);

    $response = $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();

    expect($response->inertiaProps('property.seller.profile_url'))->toBe('/sellers/'.SellerUrl::segment($seller))
        ->and($response->inertiaProps('property.seller.verification.level'))->toBe('email_verified');

    $english = $this->get("/en/properties/{$property->id}-{$property->slug}");

    expect($english->inertiaProps('property.seller.profile_url'))->toBe('/en/sellers/'.SellerUrl::segment($seller));
});

it('uses a constant number of queries however many listings there are', function () {
    $seller = profileSeller();
    Property::factory()->count(2)->approved()->withImages(1)->create(['user_id' => $seller->id]);
    Property::factory()->count(2)->rented()->create(['user_id' => $seller->id]);

    $count = function () use ($seller): int {
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });
        $this->get(profileUrl($seller))->assertOk();

        return $queries;
    };

    // Warm the cached site settings so only the listing queries are compared.
    $this->get(profileUrl($seller))->assertOk();

    $few = $count();

    Property::factory()->count(6)->approved()->withImages(1)->create(['user_id' => $seller->id]);
    Property::factory()->count(6)->rented()->create(['user_id' => $seller->id]);

    expect($count())->toBe($few);
});
