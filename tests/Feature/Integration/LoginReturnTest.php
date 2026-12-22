<?php

use App\Models\Favourite;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Engagement/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
});

it('sends a guest who tapped "log in to contact" or the heart back to the listing after signing in', function (string $prefix): void {
    $property = engagementListing();
    $user = User::factory()->approved()->buyer()->create(['password' => 'password']);
    $listing = "{$prefix}/properties/{$property->id}-{$property->slug}";

    // 1. A guest on the listing: the page is fine and offers no number.
    $this->get($listing)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('engagement.is_owner', false)
        ->where('auth.user', null));

    // 2. The components link to login with the page's own (localised) URL.
    $this->get("{$prefix}/login?redirect=".urlencode($listing))->assertOk();

    // 3. Signing in lands back on that exact listing.
    $this->post("{$prefix}/login", ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(url($listing));

    // 4. And there the signed-in buyer can now contact and save.
    $this->get($listing)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.id', $user->id)
        ->where('engagement.can_engage', true));

    $this->postJson(route('favourites.toggle', $property))->assertOk()->assertJson(['favourited' => true]);
    expect(Favourite::query()->where('user_id', $user->id)->where('property_id', $property->id)->exists())->toBeTrue();
})->with(['bangla' => [''], 'english' => ['/en']]);

it('does not return a pending account to the listing', function (): void {
    $property = engagementListing();
    $user = User::factory()->pending()->buyer()->create(['password' => 'password']);
    $listing = "/properties/{$property->id}-{$property->slug}";

    $this->get('/login?redirect='.urlencode($listing));
    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect($response->headers->get('Location'))->not->toContain($listing);
});
