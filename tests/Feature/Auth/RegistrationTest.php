<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\AccountVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

function registrationPayload(array $overrides = []): array
{
    return [
        'name' => 'রহিম উদ্দিন',
        'email' => 'Rahim@Example.com',
        'phone' => '01712345678',
        'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1',
        'account_type' => 'buyer',
        'terms' => '1',
        ...$overrides,
    ];
}

it('shows the registration page', function (): void {
    $this->get('/register')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('auth/register'));
    $this->get('/en/register')->assertOk();
});

it('registers a pending user, logs them in and lands on the status screen', function (): void {
    Notification::fake();

    $this->post('/register', registrationPayload())->assertRedirect(route('account.status'));

    $user = User::where('email', 'rahim@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->phone)->toBe('01712345678')
        ->and($user->locale)->toBe('bn')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->approved_at)->toBeNull()
        ->and($user->password)->not->toBe('secret-pass-1');

    Notification::assertSentTo($user, AccountVerifyEmail::class);
});

it('stores the english locale for visitors registering from /en', function (): void {
    Notification::fake();

    $this->get('/en/register');
    $this->post('/register', registrationPayload())->assertRedirect(route('en.account.status'));

    expect(User::firstWhere('email', 'rahim@example.com')->locale)->toBe('en');
});

it('normalises phone numbers', function (string $input): void {
    Notification::fake();

    $this->post('/register', registrationPayload(['phone' => $input]))->assertSessionHasNoErrors();

    expect(User::firstWhere('email', 'rahim@example.com')->phone)->toBe('01712345678');
})->with(['+8801712345678', '8801712345678', '017 1234-5678', '০১৭১২৩৪৫৬৭৮']);

it('maps the account type to roles', function (string $type, array $roles): void {
    Notification::fake();

    $this->post('/register', registrationPayload(['account_type' => $type]))->assertSessionHasNoErrors();

    $user = User::firstWhere('email', 'rahim@example.com');

    expect($user->roles->map(fn ($assignment) => $assignment->role->value)->sort()->values()->all())->toBe($roles);
})->with([
    ['seller', ['seller']],
    ['buyer', ['buyer']],
    ['both', ['buyer', 'seller']],
]);

it('refuses to self-assign the admin role or any unknown type', function (string $type): void {
    $this->post('/register', registrationPayload(['account_type' => $type]))->assertSessionHasErrors('account_type');

    expect(User::count())->toBe(0);
})->with(['admin', 'super_admin', '', 'seller,admin']);

it('ignores status, role and verification fields sent by the client', function (): void {
    Notification::fake();

    $this->post('/register', registrationPayload([
        'status' => 'approved',
        'role' => 'admin',
        'roles' => ['admin'],
        'email_verified_at' => now()->toDateTimeString(),
        'approved_at' => now()->toDateTimeString(),
        'admin_verified_at' => now()->toDateTimeString(),
    ]))->assertSessionHasNoErrors();

    $user = User::firstWhere('email', 'rahim@example.com');

    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->approved_at)->toBeNull()
        ->and($user->admin_verified_at)->toBeNull();
});

it('validates the registration form', function (array $overrides, string $field): void {
    $this->post('/register', registrationPayload($overrides))->assertSessionHasErrors($field);

    expect(User::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'nope'], 'email'],
    'landline phone' => [['phone' => '0221234567'], 'phone'],
    'short phone' => [['phone' => '0171234'], 'phone'],
    'operator 012' => [['phone' => '01212345678'], 'phone'],
    'short password' => [['password' => 'short1', 'password_confirmation' => 'short1'], 'password'],
    'password mismatch' => [['password_confirmation' => 'different-1'], 'password'],
    'terms not accepted' => [['terms' => '0'], 'terms'],
    'terms missing' => [['terms' => null], 'terms'],
]);

it('rejects duplicate emails and phones', function (): void {
    User::factory()->create(['email' => 'rahim@example.com', 'phone' => '01712345678']);

    $this->post('/register', registrationPayload())->assertSessionHasErrors(['email', 'phone']);
    $this->post('/register', registrationPayload(['email' => 'new@example.com', 'phone' => '+8801712345678']))
        ->assertSessionHasErrors('phone');
});

it('throttles registrations', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/register', []);
    }

    $this->post('/register', registrationPayload())->assertStatus(429);
});

it('keeps signed-in users away from the registration form', function (): void {
    $this->actingAs(User::factory()->create())->get('/register')->assertRedirect();
});

it('gives validation messages in Bangla', function (): void {
    $this->post('/register', [])->assertSessionHasErrors(['name' => 'অনুগ্রহ করে আপনার নাম লিখুন।']);
});

it('knows the roles a self registered user can choose', function (): void {
    expect(UserRole::selfAssignable())->not->toContain(UserRole::Admin);
});
