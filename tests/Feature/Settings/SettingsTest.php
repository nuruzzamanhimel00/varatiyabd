<?php

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Settings;
use App\Support\Settings\SettingsRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

function settings(): Settings
{
    return app(Settings::class);
}

it('serves the registry default until an admin stores a value', function (): void {
    expect(settings()->get('general', 'contact_email'))->toBeNull()
        ->and(settings()->isOverridden('general', 'contact_email'))->toBeFalse();

    settings()->update('general', ['contact_email' => 'help@example.test']);

    expect(settings()->get('general', 'contact_email'))->toBe('help@example.test')
        ->and(settings()->isOverridden('general', 'contact_email'))->toBeTrue();
});

it('returns to the default when a value is blanked', function (): void {
    settings()->update('general', ['contact_phone' => '01712345678']);
    settings()->update('general', ['contact_phone' => '']);

    expect(settings()->get('general', 'contact_phone'))->toBeNull()
        ->and(SystemSetting::query()->count())->toBe(0);
});

it('refuses keys that are not in the registry', function (): void {
    settings()->update('general', ['app_key' => 'nope']);
})->throws(ValidationException::class);

it('validates every value before saving any', function (): void {
    try {
        settings()->update('general', ['contact_phone' => '01712345678', 'contact_email' => 'not-an-email']);
    } catch (ValidationException) {
    }

    expect(SystemSetting::query()->count())->toBe(0);
});

it('writes an audit entry with the old and new value', function (): void {
    $admin = User::factory()->admin()->create();

    $changed = settings()->update('general', ['contact_phone' => '01711111111'], $admin);
    settings()->update('general', ['contact_phone' => '01722222222'], $admin);

    $log = ActivityLog::query()->where('action', 'settings.updated')->latest('id')->firstOrFail();

    expect($changed)->toBe(['contact_phone'])
        ->and($log->properties['changes']['contact_phone'])->toBe(['old' => '01711111111', 'new' => '01722222222']);
});

it('does not log or invalidate anything when nothing changed', function (): void {
    settings()->update('general', ['contact_phone' => '01711111111']);
    $before = ActivityLog::query()->count();

    expect(settings()->update('general', ['contact_phone' => '01711111111']))->toBe([])
        ->and(ActivityLog::query()->count())->toBe($before);
});

it('sees a new value immediately although overrides are cached', function (): void {
    settings()->update('general', ['contact_phone' => '01711111111']);
    expect(Cache::has(Settings::CACHE_KEY))->toBeFalse();

    settings()->get('general', 'contact_phone');
    expect(Cache::has(Settings::CACHE_KEY))->toBeTrue();

    settings()->update('general', ['contact_phone' => '01733333333']);

    expect(settings()->get('general', 'contact_phone'))->toBe('01733333333');
});

it('shares only public settings with the browser', function (): void {
    settings()->update('general', ['contact_email' => 'help@example.test']);

    $public = settings()->publicSettings();

    expect($public['general']['contact_email'])->toBe('help@example.test');

    foreach (SettingsRegistry::groups() as $group => $definitions) {
        foreach ($definitions as $definition) {
            if (! $definition->public || $definition->sensitive) {
                expect($public[$group] ?? [])->not->toHaveKey($definition->key);
            }
        }
    }
});

it('lets only admins open or change settings', function (): void {
    $seller = User::factory()->seller()->create();
    $admin = User::factory()->admin()->create();

    $this->get('/admin/settings/general')->assertRedirect();
    $this->actingAs($seller)->get('/admin/settings/general')->assertForbidden();
    $this->actingAs($seller)->put('/admin/settings/general', ['values' => ['contact_phone' => '1']])->assertForbidden();

    $this->actingAs($admin)->get('/admin/settings/general')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/settings/show')->where('group', 'general')->has('fields', 2));
    $this->actingAs($admin)->get('/admin/settings/missing')->assertNotFound();
});

it('saves a group through the admin form', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/settings/general', ['values' => ['contact_email' => 'help@example.test']])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect(settings()->get('general', 'contact_email'))->toBe('help@example.test');

    $this->actingAs($admin)
        ->put('/admin/settings/general', ['values' => ['contact_email' => 'broken']])
        ->assertSessionHasErrors('contact_email');
});
