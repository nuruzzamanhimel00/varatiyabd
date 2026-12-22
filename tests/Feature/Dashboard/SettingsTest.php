<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('requires an approved signed in user', function (): void {
    $this->get('/settings')->assertRedirect('/login');
    $this->patch('/settings', ['locale' => 'en'])->assertRedirect('/login');
    $this->actingAs(User::factory()->pending()->create())->get('/settings')->assertRedirect('/account/status');
});

it('shows the saved language', function (): void {
    $user = User::factory()->approved()->create(['locale' => 'en']);

    $this->actingAs($user)->get('/settings')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/settings')
            ->where('settings.locale', 'en'));
});

it('saves the preferred language and returns to settings in it', function (): void {
    $user = User::factory()->approved()->create(['locale' => 'bn']);

    $this->actingAs($user)->patch('/settings', ['locale' => 'en'])
        ->assertRedirect('/en/settings')
        ->assertSessionHas('success', 'Settings saved.');

    expect($user->fresh()->locale)->toBe('en');

    $this->patch('/en/settings', ['locale' => 'bn'])
        ->assertRedirect('/settings')
        ->assertSessionHas('success', 'সেটিংস সংরক্ষণ করা হয়েছে।');

    expect($user->fresh()->locale)->toBe('bn');
});

it('rejects unsupported languages and missing values', function (mixed $value): void {
    $user = User::factory()->approved()->create(['locale' => 'bn']);

    $this->actingAs($user)->from('/settings')->patch('/settings', ['locale' => $value])
        ->assertRedirect('/settings')
        ->assertSessionHasErrors('locale');

    expect($user->fresh()->locale)->toBe('bn');
})->with(['fr', '', null, [['en']]]);

it('only ever changes the language, never roles or status', function (): void {
    $user = User::factory()->approved()->buyer()->create();

    $this->actingAs($user)->patch('/settings', ['locale' => 'en', 'status' => 'blocked', 'name' => 'Hacker', 'role' => 'admin'])
        ->assertRedirect();

    $fresh = $user->fresh();

    expect($fresh->locale)->toBe('en')
        ->and($fresh->status->value)->toBe('approved')
        ->and($fresh->name)->toBe($user->name)
        ->and($fresh->isAdmin())->toBeFalse();
});
