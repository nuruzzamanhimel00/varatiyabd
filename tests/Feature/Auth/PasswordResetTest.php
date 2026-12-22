<?php

use App\Models\User;
use App\Notifications\AccountResetPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;

it('shows the forgot password and reset pages', function (): void {
    $this->get('/forgot-password')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('auth/forgot-password'));
    $this->get('/reset-password/some-token?email=a@b.co')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/reset-password')->where('token', 'some-token')->where('email', 'a@b.co'));
});

it('answers identically for known and unknown emails', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
    $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'ghost@example.com']);

    $known->assertRedirect('/forgot-password')->assertSessionHas('success', __('account.password.link_sent'))->assertSessionHasNoErrors();
    $unknown->assertRedirect('/forgot-password')->assertSessionHas('success', __('account.password.link_sent'))->assertSessionHasNoErrors();

    Notification::assertSentTo($user, AccountResetPassword::class);
    Notification::assertCount(1);
});

it('throttles reset link requests', function (): void {
    Notification::fake();

    for ($i = 0; $i < 5; $i++) {
        $this->post('/forgot-password', ['email' => 'ghost@example.com'])->assertRedirect();
    }

    $this->post('/forgot-password', ['email' => 'ghost@example.com'])->assertStatus(429);
});

it('validates the email format on the request form', function (): void {
    $this->post('/forgot-password', ['email' => 'nope'])->assertSessionHasErrors('email');
});

it('resets the password once with a valid token and rotates the remember token', function (): void {
    Event::fake([PasswordReset::class]);
    $user = User::factory()->create(['remember_token' => 'old-token']);
    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'brand-new-pass-1',
        'password_confirmation' => 'brand-new-pass-1',
    ])->assertRedirect(route('login'))->assertSessionHas('success');

    $user->refresh();
    expect(Hash::check('brand-new-pass-1', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old-token');
    Event::assertDispatched(PasswordReset::class);

    // The token is single use.
    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'another-pass-2',
        'password_confirmation' => 'another-pass-2',
    ])->assertSessionHasErrors('email');
});

it('gives one generic error for a bad token and an unknown email', function (): void {
    $user = User::factory()->create();
    $payload = ['password' => 'brand-new-pass-1', 'password_confirmation' => 'brand-new-pass-1'];

    $badToken = $this->post('/reset-password', ['token' => 'wrong', 'email' => $user->email, ...$payload]);
    $unknown = $this->post('/reset-password', ['token' => 'wrong', 'email' => 'ghost@example.com', ...$payload]);

    $badToken->assertSessionHasErrors(['email' => __('account.password.invalid_link')]);
    $unknown->assertSessionHasErrors(['email' => __('account.password.invalid_link')]);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('rejects expired tokens', function (): void {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->travel(61)->minutes();

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'brand-new-pass-1',
        'password_confirmation' => 'brand-new-pass-1',
    ])->assertSessionHasErrors('email');
});

it('enforces the password rules when resetting', function (): void {
    $user = User::factory()->create();

    $this->post('/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');
});

it('ends other database sessions after a reset', function (): void {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();
    DB::table('sessions')->insert(['id' => 'other-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    $this->post('/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'brand-new-pass-1',
        'password_confirmation' => 'brand-new-pass-1',
    ])->assertRedirect();

    expect(DB::table('sessions')->where('id', 'other-session')->exists())->toBeFalse();
});

it('links to the english reset page for english users', function (): void {
    Notification::fake();
    $user = User::factory()->create(['locale' => 'en']);

    $notification = new AccountResetPassword('tok');
    $mail = $notification->toMail($user);

    expect($mail->actionUrl)->toContain('/en/reset-password/tok');
});
