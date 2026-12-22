<?php

use App\Models\Favourite;
use App\Models\Property;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

it('requires sign-in', function (): void {
    $property = engagementListing();

    $this->post(route('favourites.toggle', $property))->assertRedirect('/login');
    $this->get(route('favourites.index'))->assertRedirect('/login');
});

it('toggles a favourite on and off', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();

    $this->actingAs($buyer)->postJson(route('favourites.toggle', $property))
        ->assertOk()->assertJson(['favourited' => true]);
    expect(Favourite::query()->where('user_id', $buyer->id)->count())->toBe(1);

    $this->actingAs($buyer)->postJson(route('favourites.toggle', $property))
        ->assertOk()->assertJson(['favourited' => false]);
    expect(Favourite::query()->count())->toBe(0);
});

it('is idempotent when the desired state is sent', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();

    foreach ([true, true, true] as $state) {
        $this->actingAs($buyer)->postJson(route('favourites.toggle', $property), ['favourited' => $state])
            ->assertOk()->assertJson(['favourited' => true]);
    }
    expect(Favourite::query()->count())->toBe(1);

    foreach ([false, false] as $state) {
        $this->actingAs($buyer)->postJson(route('favourites.toggle', $property), ['favourited' => $state])
            ->assertOk()->assertJson(['favourited' => false]);
    }
    expect(Favourite::query()->count())->toBe(0);
});

it('only lets people save publicly visible listings', function (string $state): void {
    $owner = User::factory()->approved()->seller()->create();
    $property = match ($state) {
        'pending' => Property::factory()->pending()->create(['user_id' => $owner->id]),
        'rented' => Property::factory()->rented()->create(['user_id' => $owner->id]),
        'lapsed' => Property::factory()->lapsed()->create(['user_id' => $owner->id]),
        'suspended owner' => Property::factory()->approved()->create([
            'user_id' => User::factory()->suspended()->seller()->create()->id,
        ]),
        'deleted' => tap(Property::factory()->approved()->create(['user_id' => $owner->id]))->delete(),
    };

    $this->actingAs(engagementBuyer())->postJson(route('favourites.toggle', $property))
        ->assertNotFound();

    expect(Favourite::query()->count())->toBe(0);
})->with(['pending', 'rented', 'lapsed', 'suspended owner', 'deleted']);

it('always lets people remove a favourite, even after the listing was hidden or deleted', function (): void {
    $buyer = engagementBuyer();
    $hidden = engagementListing();
    $deleted = engagementListing();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $hidden->id]);
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $deleted->id]);

    $hidden->forceFill(['status' => 'rejected'])->save();
    $deleted->delete();

    $this->actingAs($buyer)->postJson(route('favourites.toggle', $hidden), ['favourited' => false])
        ->assertOk()->assertJson(['favourited' => false]);
    $this->actingAs($buyer)->postJson(route('favourites.toggle', $deleted))
        ->assertOk()->assertJson(['favourited' => false]);

    expect(Favourite::query()->count())->toBe(0);
});

it('redirects back for non-JSON requests', function (): void {
    $this->actingAs(engagementBuyer())
        ->from('/somewhere')
        ->post(route('favourites.toggle', engagementListing()))
        ->assertRedirect('/somewhere');
});

it('validates the desired state', function (): void {
    $this->actingAs(engagementBuyer())
        ->postJson(route('favourites.toggle', engagementListing()), ['favourited' => 'maybe'])
        ->assertUnprocessable();
});

it('lists the users own favourites as cards', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    Favourite::factory()->create(['property_id' => engagementListing()->id]);

    $this->actingAs($buyer)->get(route('favourites.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/favourites/index')
            ->has('favourites.data', 1)
            ->where('favourites.data.0.available', true)
            ->where('favourites.data.0.property.id', $property->id)
            ->where('favourites.data.0.property.title', $property->title)
            ->where('favourites.data.0.property.monthly_rent', $property->monthly_rent)
            ->has('favourites.data.0.property.location_label'));
});

it('shows listings that are no longer public as unavailable tiles without their details', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing(['title' => 'Secret penthouse title']);
    Favourite::factory()->create(['user_id' => $buyer->id, 'property_id' => $property->id]);
    $property->forceFill(['status' => 'rented'])->save();

    $response = $this->actingAs($buyer)->get(route('favourites.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('favourites.data', 1)
            ->where('favourites.data.0.available', false)
            ->where('favourites.data.0.property', null)
            ->where('favourites.data.0.property_id', $property->id));

    expect($response->getContent())->not->toContain('Secret penthouse title')
        ->not->toContain($property->slug);
});

it('paginates favourites', function (): void {
    $buyer = engagementBuyer();
    Favourite::factory()->count(14)->create(['user_id' => $buyer->id]);

    $this->actingAs($buyer)->get(route('favourites.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('favourites.data', 12)
            ->where('favourites.total', 14));
});
