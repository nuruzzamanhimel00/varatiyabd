<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;

it('shows the admin login screen', function (): void {
    $this->get('/admin/login')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('auth/admin-login'));
});

it('sends guests of admin pages to the admin login', function (): void {
    $this->get('/admin/users')->assertRedirect('/admin/login');
    $this->get('/en/admin/users')->assertRedirect('/en/admin/login');
});

it('signs an approved admin in and redirects to the admin area', function (): void {
    $admin = User::factory()->admin()->create();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.users.index'));

    $this->assertAuthenticatedAs($admin);
});

it('returns an admin to the page they were heading to', function (): void {
    $admin = User::factory()->admin()->create();

    $this->get('/admin/users')->assertRedirect('/admin/login');
    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(url('/admin/users'));
});

it('refuses sellers and buyers on the admin screen exactly like a wrong password', function (string $role): void {
    $user = User::factory()->{$role}()->create();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('account.auth.failed')]);

    $this->assertGuest();
})->with(['seller', 'buyer']);

it('refuses blocked admins', function (): void {
    $admin = User::factory()->admin()->blocked()->create();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('sends a suspended admin to the status screen only', function (): void {
    $admin = User::factory()->admin()->suspended()->create();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('account.status'));
    $this->get('/admin/users')->assertRedirect('/account/status');
});

it('throttles admin login separately per email and ip', function (): void {
    $admin = User::factory()->admin()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password']);
    }

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    RateLimiter::clear('admin|'.strtolower($admin->email).'|127.0.0.1');
});

it('regenerates the session on admin login', function (): void {
    $admin = User::factory()->admin()->create();
    $this->get('/admin/login');
    $before = session()->getId();

    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password']);

    expect(session()->getId())->not->toBe($before);
});
