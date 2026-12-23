<?php

use App\Models\User;
use App\Services\Settings;
use App\Support\Settings\Groups\MaintenanceGroup;
use Illuminate\Testing\TestResponse;

function switchMaintenance(bool $on, array $extra = []): void
{
    app(Settings::class)->update(MaintenanceGroup::key(), ['enabled' => $on, ...$extra]);
}

function assertMaintenance(TestResponse $response): void
{
    $response->assertStatus(503)
        ->assertHeader('Retry-After', '900')
        ->assertInertia(fn ($page) => $page->component('errors/maintenance'));
}

it('serves everything normally while maintenance is off', function (): void {
    $this->get('/')->assertOk();
    $this->get('/properties')->assertOk();
});

it('shows a guest the 503 page with Retry-After on every public route', function (string $url): void {
    switchMaintenance(true);

    assertMaintenance($this->get($url));
})->with(['/', '/properties', '/contact', '/login', '/register', '/en', '/en/properties', '/no-such-page']);

it('refuses guest form posts too', function (): void {
    switchMaintenance(true);

    assertMaintenance($this->post('/login', ['email' => 'a@example.test', 'password' => 'x']));
    assertMaintenance($this->post('/register', []));
});

it('shows signed-in buyers and sellers the 503 page', function (string $role): void {
    switchMaintenance(true);
    $user = User::factory()->{$role}()->create();

    assertMaintenance($this->actingAs($user)->get('/'));
    assertMaintenance($this->actingAs($user)->get('/dashboard'));
    assertMaintenance($this->actingAs($user)->get('/admin/dashboard'));
})->with(['buyer', 'seller']);

it('lets a signed-in admin use the whole site', function (): void {
    switchMaintenance(true);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/')->assertOk();
    $this->actingAs($admin)->get('/properties')->assertOk();
    $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($admin)->get('/en/admin/settings/maintenance')->assertOk();
});

it('tells admins maintenance is on through the shared flag', function (): void {
    switchMaintenance(true);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/dashboard')
        ->assertInertia(fn ($page) => $page->where('settings.maintenance.enabled', true));
});

it('keeps the admin sign-in reachable so an admin is never locked out', function (): void {
    switchMaintenance(true);
    $admin = User::factory()->admin()->create();

    $this->get('/admin/login')->assertOk()->assertInertia(fn ($page) => $page->component('auth/admin-login'));
    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));

    $this->get('/admin/dashboard')->assertOk();
});

it('keeps the English admin sign-in reachable', function (): void {
    switchMaintenance(true);

    $this->get('/en/admin/login')->assertOk();
});

it('lets a signed-in non-admin sign out', function (): void {
    switchMaintenance(true);
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($buyer)->post('/logout')->assertRedirect();

    $this->assertGuest();
});

it('keeps health, robots and sitemaps reachable', function (string $url): void {
    switchMaintenance(true);

    $this->get($url)->assertOk();
})->with(['/up', '/robots.txt', '/sitemap.xml']);

it('answers JSON callers with a JSON 503', function (): void {
    switchMaintenance(true, ['message_en' => 'Back at noon']);

    $this->getJson('/en/properties')
        ->assertStatus(503)
        ->assertHeader('Retry-After', '900')
        ->assertExactJson(['message' => 'Back at noon']);
});

it('shows the admin message in the visitor language and falls back to the other language', function (): void {
    switchMaintenance(true, ['message_bn' => 'কাজ চলছে', 'message_en' => 'Work in progress']);

    $this->get('/')->assertInertia(fn ($page) => $page->where('message', 'কাজ চলছে'));
    $this->get('/en')->assertInertia(fn ($page) => $page->where('message', 'Work in progress'));

    switchMaintenance(true, ['message_bn' => '']);

    $this->get('/')->assertInertia(fn ($page) => $page->where('message', 'Work in progress'));
});

it('falls back to the standard text when no message is stored', function (): void {
    switchMaintenance(true);

    $this->get('/')->assertInertia(fn ($page) => $page->where('message', null));
});

it('returns to normal as soon as maintenance is switched off', function (): void {
    switchMaintenance(true);
    $this->get('/')->assertStatus(503);

    switchMaintenance(false);
    $this->get('/')->assertOk();
});
