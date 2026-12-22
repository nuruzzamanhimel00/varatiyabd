<?php

use App\Models\User;
use App\Notifications\AccountVerifyEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

function verificationUrlFor(User $user, ?string $hash = null, ?int $id = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $id ?? $user->id,
        'hash' => $hash ?? sha1($user->email),
    ]);
}

it('shows the notice to unverified users, even while pending', function (): void {
    $user = User::factory()->pending()->unverified()->create();

    $this->actingAs($user)->get('/email/verify')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/verify-email'));
});

it('sends verified users from the notice to their landing page', function (): void {
    $this->actingAs(User::factory()->create())->get('/email/verify')->assertRedirect(route('dashboard'));
    $this->actingAs(User::factory()->pending()->create())->get('/email/verify')->assertRedirect(route('account.status'));
});

it('requires a signed-in user', function (): void {
    $user = User::factory()->unverified()->create();

    $this->get('/email/verify')->assertRedirect('/login');
    $this->get(verificationUrlFor($user))->assertRedirect('/login');
    $this->post('/email/verification-notification')->assertRedirect('/login');
});

it('verifies the email through the signed link', function (): void {
    Event::fake([Verified::class]);
    $user = User::factory()->pending()->unverified()->create();

    $this->actingAs($user)->get(verificationUrlFor($user))->assertRedirect(route('account.status'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

it('rejects a wrong hash, another users id and an unsigned link', function (): void {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();

    $this->actingAs($user)->get(verificationUrlFor($user, hash: sha1('wrong@example.com')))->assertForbidden();
    $this->actingAs($user)->get(verificationUrlFor($other))->assertForbidden();
    $this->actingAs($user)->get("/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects an expired link', function (): void {
    $user = User::factory()->unverified()->create();
    $url = verificationUrlFor($user);

    $this->travel(2)->hours();

    $this->actingAs($user)->get($url)->assertForbidden();
});

it('resends the verification email and throttles it', function (): void {
    Notification::fake();
    $user = User::factory()->pending()->unverified()->create();

    $this->actingAs($user)->post('/email/verification-notification')->assertRedirect()->assertSessionHas('success');
    Notification::assertSentTo($user, AccountVerifyEmail::class);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/email/verification-notification');
    }

    $this->post('/email/verification-notification')->assertStatus(429);
});

it('does not resend to verified users', function (): void {
    Notification::fake();

    $this->actingAs(User::factory()->create())->post('/email/verification-notification')->assertRedirect(route('dashboard'));

    Notification::assertNothingSent();
});

it('builds locale aware signed links', function (): void {
    $english = User::factory()->unverified()->create(['locale' => 'en']);
    $bangla = User::factory()->unverified()->create(['locale' => 'bn']);

    expect((new AccountVerifyEmail)->toMail($english)->actionUrl)->toContain('/en/email/verify/')->toContain('signature=')
        ->and((new AccountVerifyEmail)->toMail($bangla)->actionUrl)->not->toContain('/en/')->toContain('signature=');
});
