<?php

use App\Models\User;
use App\Services\Settings;
use App\Support\Settings\Groups\PrivacyGroup;
use App\Support\Settings\SettingsRegistry;
use Illuminate\Validation\ValidationException;

it('declares the consent keys and shares every one of them publicly', function (): void {
    $definitions = collect(SettingsRegistry::group('privacy'));

    expect($definitions->pluck('key')->all())->toBe(['consent_required', 'banner_text_bn', 'banner_text_en', 'policy_url'])
        ->and($definitions->every(fn ($definition) => $definition->public && ! $definition->sensitive))->toBeTrue()
        ->and(PrivacyGroup::key())->toBe('privacy');
});

it('requires consent and uses the built-in texts by default', function (): void {
    $settings = app(Settings::class);

    expect($settings->bool('privacy', 'consent_required'))->toBeTrue()
        ->and($settings->string('privacy', 'banner_text_bn'))->toBeNull()
        ->and($settings->string('privacy', 'banner_text_en'))->toBeNull()
        ->and($settings->string('privacy', 'policy_url'))->toBeNull();

    $this->get('/')->assertInertia(fn ($page) => $page
        ->where('settings.privacy.consent_required', true)
        ->where('settings.privacy.banner_text_bn', null)
        ->where('settings.privacy.banner_text_en', null)
        ->where('settings.privacy.policy_url', null));
});

it('shares exactly the consent settings with every page, in both languages', function (string $url): void {
    app(Settings::class)->update('privacy', [
        'consent_required' => false,
        'banner_text_en' => 'We use cookies.',
        'policy_url' => 'https://example.test/privacy',
    ]);

    $this->get($url)->assertInertia(fn ($page) => $page
        ->where('settings.privacy.consent_required', false)
        ->where('settings.privacy.banner_text_en', 'We use cookies.')
        ->where('settings.privacy.policy_url', 'https://example.test/privacy')
        ->has('settings.privacy', 4));
})->with(['/', '/en', '/privacy', '/en/privacy']);

it('lets an admin save the group and rejects bad values', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/settings/privacy', ['values' => [
        'consent_required' => false,
        'banner_text_bn' => 'কুকি ব্যবহার হয়।',
        'policy_url' => 'https://example.test/policy',
    ]])->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(app(Settings::class)->bool('privacy', 'consent_required'))->toBeFalse()
        ->and(app(Settings::class)->string('privacy', 'banner_text_bn'))->toBe('কুকি ব্যবহার হয়।');

    foreach ([
        ['policy_url', 'javascript:alert(1)'],
        ['policy_url', 'just text'],
        ['banner_text_bn', str_repeat('a', 301)],
        ['banner_text_en', str_repeat('a', 301)],
        ['consent_required', 'maybe'],
    ] as [$key, $value]) {
        $this->actingAs($admin)->put('/admin/settings/privacy', ['values' => [$key => $value]])
            ->assertSessionHasErrors($key);
    }
});

it('rejects an unsafe policy link when saving through the service', function (): void {
    app(Settings::class)->update('privacy', ['policy_url' => 'ftp://example.test/p']);
})->throws(ValidationException::class);

it('keeps the consent cookie out of the server: pages render the same with any cookie', function (): void {
    $this->withUnencryptedCookie('vbd_consent', 'v1-all')->get('/')->assertOk();
    $this->withUnencryptedCookie('vbd_consent', '<script>')->get('/en')->assertOk();
});

it('keeps the CSP ad hosts tied to active ads, not to consent', function (): void {
    $policy = fn (): string => (string) $this->get('/')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy())->not->toContain('googlesyndication');

    app(Settings::class)->update('ads', ['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

    expect($policy())->toContain('https://pagead2.googlesyndication.com');
});
