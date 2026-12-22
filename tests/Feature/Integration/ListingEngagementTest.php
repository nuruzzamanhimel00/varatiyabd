<?php

use App\Models\Favourite;
use App\Models\Property;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Engagement/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Every key and every scalar value anywhere in a decoded Inertia page.
 *
 * @return array{keys: list<string>, values: list<string>}
 */
function integrationWalk(mixed $node): array
{
    $keys = [];
    $values = [];

    $visit = function (mixed $item) use (&$visit, &$keys, &$values): void {
        if (is_array($item)) {
            foreach ($item as $key => $child) {
                if (is_string($key)) {
                    $keys[] = $key;
                }

                $visit($child);
            }

            return;
        }

        if ($item !== null && ! is_bool($item)) {
            $values[] = (string) $item;
        }
    };

    $visit($node);

    return ['keys' => $keys, 'values' => $values];
}

/**
 * @return array{0: Property, 1: User, 2: list<string>}
 */
function integrationListingWithSecrets(): array
{
    $owner = User::factory()->approved()->seller()->adminVerified()->create([
        'name' => 'Rahim Uddin',
        'email' => 'rahim-private@example.com',
        'phone' => '01711223344',
    ]);
    $property = engagementListing([
        'contact_phone' => '01811223344',
        'whatsapp_number' => '01911223344',
    ], $owner);

    return [$property, $owner, ['01711223344', '01811223344', '01911223344', '+8801711223344', '8801811223344', 'rahim-private@example.com']];
}

it('never puts a phone number, email or owner id into the details page props, for any viewer', function (string $viewer): void {
    [$property, $owner, $secrets] = integrationListingWithSecrets();

    $user = match ($viewer) {
        'guest' => null,
        'buyer' => engagementBuyer(),
        'owner' => $owner,
    };

    $response = ($user === null ? $this : $this->actingAs($user))
        ->get("/properties/{$property->id}-{$property->slug}")
        ->assertOk();

    $page = $response->inertiaPage();
    $props = $page['props'];

    // The shared auth prop may carry the VIEWER's own email, nothing else.
    unset($props['auth']);

    $walked = integrationWalk($props);
    $json = json_encode($props, JSON_THROW_ON_ERROR);

    foreach ($secrets as $secret) {
        expect($json)->not->toContain($secret);

        foreach ($walked['values'] as $value) {
            expect($value)->not->toContain($secret);
        }
    }

    expect($walked['keys'])->not->toContain('phone', 'email', 'contact_phone', 'whatsapp_number', 'whatsapp_url', 'number', 'user_id', 'owner_id', 'owner', 'seller_id');
    expect(array_keys($props['engagement']))->toEqualCanonicalizing(['is_owner', 'favourited', 'can_engage', 'contact_types']);
})->with(['guest', 'buyer', 'owner']);

it('tells the page who is looking, decided on the server', function (): void {
    [$property, $owner] = integrationListingWithSecrets();
    $url = "/properties/{$property->id}-{$property->slug}";
    $buyer = engagementBuyer();

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('engagement.is_owner', false)
        ->where('engagement.favourited', false)
        ->where('engagement.can_engage', true)
        ->where('engagement.contact_types', ['call', 'whatsapp', 'form']));

    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);

    $this->actingAs($buyer)->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('engagement.is_owner', false)
        ->where('engagement.favourited', true));

    $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $page) => $page
        ->where('engagement.is_owner', true)
        ->where('engagement.favourited', false));
});

it('only offers the contact methods the owner makes available', function (): void {
    $owner = User::factory()->approved()->seller()->create(['phone' => '01712345678']);
    $hidden = engagementListing(['show_phone' => false, 'whatsapp_number' => null], $owner);
    $profilePhone = engagementListing(['contact_phone' => null, 'whatsapp_number' => null], $owner);

    $this->get("/properties/{$hidden->id}-{$hidden->slug}")
        ->assertInertia(fn (Assert $page) => $page->where('engagement.contact_types', ['form']));

    $this->get("/properties/{$profilePhone->id}-{$profilePhone->slug}")
        ->assertInertia(fn (Assert $page) => $page->where('engagement.contact_types', ['call', 'whatsapp', 'form']));
});

it('keeps a rented listing page up with contact, save and report closed', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    $property->forceFill(['status' => 'rented', 'rented_at' => now()])->save();
    $url = "/properties/{$property->id}-{$property->slug}";

    $this->actingAs($buyer)->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('property.is_rented', true)
            ->where('engagement.can_engage', false)
            ->where('engagement.contact_types', [])
            ->where('engagement.favourited', true));

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])->assertNotFound();
    $this->actingAs($buyer)->postJson(route('reports.store', $property), ['reason' => 'other'])->assertNotFound();
    $this->actingAs($buyer)->postJson(route('favourites.toggle', $property), ['favourited' => false])
        ->assertOk()->assertJson(['favourited' => false]);
});

it('lets guests reach the page but not the engagement endpoints', function (): void {
    $property = engagementListing();

    $this->get("/properties/{$property->id}-{$property->slug}")->assertOk();
    $this->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])->assertUnauthorized();
    $this->postJson(route('favourites.toggle', $property))->assertUnauthorized();
    $this->postJson(route('reports.store', $property), ['reason' => 'other'])->assertUnauthorized();
});

it('refuses non-approved accounts at the endpoints, so they never receive a number', function (string $state): void {
    $property = engagementListing();
    $user = User::factory()->{$state}()->buyer()->create();

    $response = $this->actingAs($user)->postJson(route('inquiries.store', $property), ['contact_type' => 'call']);

    expect($response->getStatusCode())->toBeIn([302, 401, 403]);
    expect($response->getContent())->not->toContain('01711111111');
    $this->assertDatabaseCount('inquiries', 0);
})->with(['pending', 'rejected', 'suspended', 'blocked']);

it('runs the whole contact flow: the number comes only from the endpoint', function (): void {
    [$property, , $secrets] = integrationListingWithSecrets();
    $buyer = engagementBuyer();

    $page = $this->actingAs($buyer)->get("/properties/{$property->id}-{$property->slug}")->assertOk();
    expect($page->getContent())->not->toContain('01811223344');

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated()
        ->assertJson(['number' => '01811223344', 'contact_type' => 'call']);

    $again = $this->actingAs($buyer)->get("/properties/{$property->id}-{$property->slug}")->assertOk();

    foreach ($secrets as $secret) {
        expect($again->getContent())->not->toContain($secret);
    }
});
