<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

function loginPayload(User $user, string $password = 'password', array $extra = []): array
{
    return ['email' => $user->email, 'password' => $password, ...$extra];
}

it('shows the login page to guests and redirects signed-in users away', function (): void {
    $this->get('/login')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('auth/login'));
    $this->get('/en/login')->assertOk();

    $this->actingAs(User::factory()->create())->get('/login')->assertRedirect();
});

it('signs in an approved user and regenerates the session', function (): void {
    $user = User::factory()->seller()->create();

    $this->get('/login');
    $before = session()->getId();

    $this->post('/login', loginPayload($user))->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($before);
});

it('lets the email be typed in any case', function (): void {
    $user = User::factory()->create(['email' => 'rahim@example.com']);

    $this->post('/login', ['email' => '  Rahim@Example.com ', 'password' => 'password'])->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

it('sends pending, rejected and suspended users to the status screen after login', function (string $state): void {
    $user = User::factory()->{$state}()->create();

    $this->post('/login', loginPayload($user))->assertRedirect(route('account.status'));

    $this->assertAuthenticatedAs($user);
})->with(['pending', 'rejected', 'suspended']);

it('ignores the intended url for accounts that are not approved', function (): void {
    $user = User::factory()->pending()->create();

    $this->withSession(['url.intended' => url('/profile')])
        ->post('/login', loginPayload($user))
        ->assertRedirect(route('account.status'));
});

it('does not let a blocked user sign in and answers like a wrong password', function (): void {
    $blocked = User::factory()->blocked()->create();
    $approved = User::factory()->create();

    $blockedResponse = $this->post('/login', loginPayload($blocked));
    $wrongResponse = $this->post('/login', loginPayload($approved, 'wrong-password'));

    $this->assertGuest();
    $blockedResponse->assertSessionHasErrors(['email' => __('account.auth.failed')]);
    $wrongResponse->assertSessionHasErrors(['email' => __('account.auth.failed')]);
});

it('gives the same answer for an unknown email and a wrong password', function (): void {
    $user = User::factory()->create();

    $unknown = $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever-123']);
    $wrong = $this->post('/login', loginPayload($user, 'wrong-password'));

    $this->assertGuest();
    $unknown->assertRedirect()->assertSessionHasErrors(['email' => __('account.auth.failed')]);
    $wrong->assertRedirect()->assertSessionHasErrors(['email' => __('account.auth.failed')]);
});

it('throttles after five failed attempts even for the right password', function (): void {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', loginPayload($user, 'wrong-password'))->assertSessionHasErrors('email');
    }

    $this->post('/login', loginPayload($user))->assertSessionHasErrors('email');
    $this->assertGuest();

    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');
});

it('keeps throttling per email so other accounts are not locked out', function (): void {
    $victim = User::factory()->create();
    $other = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->post('/login', loginPayload($victim, 'wrong-password'));
    }

    $this->post('/login', loginPayload($other))->assertRedirect();
    $this->assertAuthenticatedAs($other);
});

it('remembers the user only when asked to', function (): void {
    $user = User::factory()->create();

    $this->post('/login', loginPayload($user))->assertCookieMissing(Auth::guard()->getRecallerName());

    $this->post('/logout');

    $this->post('/login', loginPayload($user, extra: ['remember' => true]))
        ->assertCookie(Auth::guard()->getRecallerName());
});

it('validates the login fields', function (): void {
    $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    $this->post('/login', ['email' => 'not-an-email', 'password' => 'x'])->assertSessionHasErrors('email');
});

it('logs out via POST, invalidates the session and redirects home', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    $before = session()->getId();

    $this->post('/logout')->assertRedirect(route('home'));

    $this->assertGuest();
    expect(session()->getId())->not->toBe($before);
});

it('does not log out on GET', function (): void {
    $this->actingAs(User::factory()->create())->get('/logout')->assertNotFound();

    $this->assertAuthenticated();
});

it('keeps English users in English after login and logout', function (): void {
    $user = User::factory()->create();

    $this->get('/en/login');
    $this->post('/login', loginPayload($user))->assertRedirect(route('en.dashboard'));

    $this->post('/logout')->assertRedirect(route('en.home'));
});

it('sends a guest back to a safe relative redirect target after signing in', function (): void {
    $user = User::factory()->approved()->create(['password' => 'password']);

    $this->get('/login?redirect='.urlencode('/properties/5'));
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(url('/properties/5'));
});

it('ignores external or protocol-relative redirect targets', function (string $target): void {
    $user = User::factory()->approved()->create(['password' => 'password']);

    $this->get('/login?redirect='.urlencode($target));
    $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect($response->headers->get('Location'))->not->toContain('evil.test');
})->with(['https://evil.test/x', '//evil.test/x', '/\\evil.test']);

it('sends an already signed-in user away from the English login page to the English dashboard', function (): void {
    $this->actingAs(User::factory()->approved()->create())
        ->get('/en/login')
        ->assertRedirect('/en/dashboard');

    $this->get('/login')->assertRedirect('/dashboard');
});

it('locks one account after too many failures from any IPs within an hour', function (): void {
    $user = User::factory()->approved()->create(['password' => 'password']);

    foreach (range(1, 30) as $ignored) {
        RateLimiter::hit('login-email|'.Str::lower($user->email), 3600);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('spends hashing time on unknown emails so they cannot be told apart by speed', function (): void {
    Hash::spy();

    $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'whatever-123']);

    Hash::shouldHaveReceived('make')->once();
});

it('refuses admin accounts on the public login exactly like a wrong password', function (string $url): void {
    $admin = User::factory()->approved()->admin()->create();
    $seller = User::factory()->approved()->seller()->create();

    $wrongPortal = $this->post($url, loginPayload($admin));
    $wrongPassword = $this->post($url, loginPayload($seller, 'wrong-password'));

    $this->assertGuest();
    $wrongPortal->assertRedirect()->assertSessionHasErrors(['email' => __('account.auth.failed')]);
    $wrongPassword->assertRedirect()->assertSessionHasErrors(['email' => __('account.auth.failed')]);
    expect(session('errors')->getBag('default')->all())->toBe([__('account.auth.failed')]);
})->with(['/login', '/en/login']);

it('treats an admin who also holds another role as an admin on the public login', function (): void {
    $user = User::factory()->approved()->admin()->create();
    $user->assignRole(UserRole::Seller);

    $this->post('/login', loginPayload($user))->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('counts wrong-portal attempts toward the login throttle', function (): void {
    $admin = User::factory()->approved()->admin()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', loginPayload($admin))->assertSessionHasErrors('email');
    }

    expect(RateLimiter::attempts(strtolower($admin->email).'|127.0.0.1'))->toBe(5);

    RateLimiter::clear(strtolower($admin->email).'|127.0.0.1');
    RateLimiter::clear('login-email|'.strtolower($admin->email));
});
