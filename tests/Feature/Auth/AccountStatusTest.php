<?php

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

it('requires sign in for the status screen', function (): void {
    $this->get('/account/status')->assertRedirect('/login');
});

it('shows a friendly screen per non approved status', function (string $state, ?string $reasonExpected): void {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get('/account/status')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('account/status')
            ->where('status', $state)
            ->where('reason', $reasonExpected)
            ->where('emailVerified', true)
            ->missing('auth.user.status_reason'));
})->with([
    'pending' => ['pending', null],
    'rejected' => ['rejected', 'Documents could not be verified.'],
    'suspended' => ['suspended', 'Suspended pending investigation.'],
]);

it('does not show the pending screen to approved users', function (): void {
    $this->actingAs(User::factory()->create())->get('/account/status')->assertRedirect(route('dashboard'));
});

it('logs blocked users out and sends them to login with a generic message', function (): void {
    $user = User::factory()->blocked()->create();

    $this->actingAs($user)->get('/account/status')
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', __('account.status.blocked_logout'));

    $this->assertGuest();
});

it('flags an unverified email on the status screen', function (): void {
    $this->actingAs(User::factory()->pending()->unverified()->create())->get('/account/status')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('emailVerified', false));
});

it('keeps non approved users out of every approved route, including profile and dashboard', function (string $state): void {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user);
    $this->get('/dashboard')->assertRedirect('/account/status');
    $this->get('/profile')->assertRedirect('/account/status');
    $this->patch('/profile', ['name' => 'Hacker'])->assertRedirect('/account/status');
    $this->put('/password', [])->assertRedirect('/account/status');
})->with(['pending', 'rejected', 'suspended', 'blocked']);

it('lets an approved user in and rechecks the status on the very next request', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertOk();

    $user->forceFill(['status' => UserStatus::Suspended])->save();

    $this->get('/dashboard')->assertRedirect('/account/status');
});

it('answers JSON callers with 403 instead of a redirect', function (): void {
    Route::middleware(['web', 'auth', 'approved'])->get('/_t/json', fn () => 'ok');

    $this->actingAs(User::factory()->pending()->create())->getJson('/_t/json')->assertForbidden();
});

it('renders the dashboard placeholder for approved users', function (): void {
    $this->actingAs(User::factory()->seller()->create())->get('/dashboard')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/index'));
});

it('redirects guests away from the dashboard', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});
