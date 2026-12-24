<?php

use App\Models\User;
use App\Services\Seo\SeoData;
use App\Services\Settings;
use App\Support\Settings\SettingsRegistry;

function storeSettings(string $group, array $values): void
{
    app(Settings::class)->update($group, $values);
}

it('registers the general, ads, email, maintenance, map, privacy, reviews, seo and social groups', function (): void {
    expect(array_keys(SettingsRegistry::groups()))->toEqual(['general', 'ads', 'email', 'maintenance', 'map', 'privacy', 'reviews', 'seo', 'social']);
});

it('keeps current behaviour when nothing is stored', function (): void {
    $settings = app(Settings::class);

    expect($settings->bool('maintenance', 'enabled'))->toBeFalse()
        ->and($settings->string('general', 'contact_email'))->toBeNull()
        ->and($settings->string('general', 'tagline_bn'))->toBeNull()
        ->and($settings->string('seo', 'meta_description_bn'))->toBeNull()
        ->and($settings->string('social', 'facebook_url'))->toBeNull();

    $this->get('/')->assertOk();
    $this->get('/contact')->assertOk()->assertInertia(
        fn ($page) => $page
            ->where('settings.general.contact_email', null)
            ->where('settings.social.facebook_url', null)
            ->where('settings.maintenance.enabled', false),
    );
});

it('rejects bad values in every group', function (string $group, string $key, string $value): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put("/admin/settings/{$group}", ['values' => [$key => $value]])
        ->assertSessionHasErrors($key);

    expect(app(Settings::class)->isOverridden($group, $key))->toBeFalse();
})->with([
    'bad email' => ['general', 'contact_email', 'not-an-email'],
    'letters in phone' => ['general', 'phone_number', 'call me maybe'],
    'letters in whatsapp' => ['general', 'whatsapp', '<script>'],
    'tagline too long' => ['general', 'tagline_bn', str_repeat('a', 161)],
    'meta description too long' => ['seo', 'meta_description_en', str_repeat('a', 301)],
    'og image not a url' => ['seo', 'og_default_image_url', 'just text'],
    'og image javascript url' => ['seo', 'og_default_image_url', 'javascript:alert(1)'],
    'facebook not a url' => ['social', 'facebook_url', 'facebook'],
    'youtube ftp' => ['social', 'youtube_url', 'ftp://example.test/x'],
    'instagram not a url' => ['social', 'instagram_url', 'insta gram'],
    'x not a url' => ['social', 'x_url', '@handle'],
    'linkedin not a url' => ['social', 'linkedin_url', 'linkedin'],
    'maintenance flag not boolean' => ['maintenance', 'enabled', 'maybe'],
    'maintenance message too long' => ['maintenance', 'message_bn', str_repeat('a', 1001)],
]);

it('names the field in the validation message', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->put('/admin/settings/social', ['values' => ['facebook_url' => 'x']]);

    $response->assertSessionHasErrors('facebook_url');
    expect(session('errors')->first('facebook_url'))->toContain('ফেসবুক')->not->toContain('facebook_url');
});

it('stores valid values of every group', function (): void {
    $admin = User::factory()->admin()->create();

    foreach ([
        ['general', ['contact_email' => 'hello@example.test', 'phone_number' => '+880 1712-345678', 'whatsapp' => '01712345678', 'tagline_bn' => 'আপনার বাসা', 'tagline_en' => 'Your home']],
        ['seo', ['meta_description_bn' => 'বিবরণ', 'meta_description_en' => 'Description', 'og_default_image_url' => 'https://example.test/og.png']],
        ['social', ['facebook_url' => 'https://facebook.com/varatiyabd', 'x_url' => 'https://x.com/varatiyabd']],
        ['maintenance', ['enabled' => true, 'message_en' => 'Back soon']],
    ] as [$group, $values]) {
        $this->actingAs($admin)->put("/admin/settings/{$group}", ['values' => $values])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    $settings = app(Settings::class);
    expect($settings->string('general', 'phone_number'))->toBe('+880 1712-345678')
        ->and($settings->string('seo', 'og_default_image_url'))->toBe('https://example.test/og.png')
        ->and($settings->string('social', 'x_url'))->toBe('https://x.com/varatiyabd')
        ->and($settings->bool('maintenance', 'enabled'))->toBeTrue();
});

it('renders every group page for an admin with its fields', function (string $group, int $fields): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get("/admin/settings/{$group}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/settings/show')
            ->where('group', $group)
            ->where('groups', ['general', 'ads', 'email', 'maintenance', 'map', 'privacy', 'reviews', 'seo', 'social'])
            ->has('fields', $fields));
})->with([['general', 5], ['email', 3], ['maintenance', 3], ['map', 16], ['privacy', 4], ['seo', 3], ['social', 5]]);

it('shares the public general and social settings with every page', function (): void {
    storeSettings('general', ['contact_email' => 'hello@example.test', 'phone_number' => '01712345678', 'tagline_en' => 'Your home']);
    storeSettings('social', ['facebook_url' => 'https://facebook.com/varatiyabd']);

    foreach (['/', '/contact', '/en/contact'] as $url) {
        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('settings.general.contact_email', 'hello@example.test')
            ->where('settings.general.phone_number', '01712345678')
            ->where('settings.general.tagline_en', 'Your home')
            ->where('settings.social.facebook_url', 'https://facebook.com/varatiyabd')
            ->where('settings.social.youtube_url', null));
    }
});

it('does not leak the SEO defaults or maintenance messages to the browser', function (): void {
    storeSettings('seo', ['meta_description_en' => 'Secret-ish default']);
    storeSettings('maintenance', ['message_en' => 'Back at noon']);

    $this->get('/')->assertInertia(fn ($page) => $page
        ->missing('settings.seo')
        ->missing('settings.maintenance.message_en')
        ->missing('settings.maintenance.message_bn'));
});

it('uses the SEO default description only when a page supplies none', function (): void {
    storeSettings('seo', ['meta_description_bn' => 'সাইটের ডিফল্ট বিবরণ', 'meta_description_en' => 'Site default description', 'og_default_image_url' => 'https://example.test/og.png']);

    app()->setLocale('bn');

    $blank = SeoData::make(title: 'T', description: '', routeName: 'home');
    $own = SeoData::make(title: 'T', description: 'Own description', routeName: 'home', image: '/img/own.png');

    expect($blank['description'])->toBe('সাইটের ডিফল্ট বিবরণ')
        ->and($blank['image'])->toBe('https://example.test/og.png')
        ->and($own['description'])->toBe('Own description')
        ->and($own['image'])->toEndWith('/img/own.png');

    app()->setLocale('en');

    expect(SeoData::make(title: 'T', description: ' ', routeName: 'home')['description'])->toBe('Site default description');
});

it('leaves SEO data untouched when no default is stored', function (): void {
    $seo = SeoData::make(title: 'T', description: '', routeName: 'home');

    expect($seo['description'])->toBe('')->and($seo['image'])->toBeNull();
});

it('translates every group, field label and hint in both languages', function (string $locale): void {
    $strings = [];

    foreach (glob(resource_path("js/i18n/modules/*.{$locale}.json")) ?: [] as $file) {
        $strings += json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    $missing = [];

    foreach (SettingsRegistry::groups() as $group => $definitions) {
        foreach (["settings.group.{$group}", "settings.groupHint.{$group}"] as $key) {
            if (! isset($strings[$key])) {
                $missing[] = $key;
            }
        }

        foreach ($definitions as $definition) {
            if (! isset($strings["settings.{$group}.{$definition->key}"])) {
                $missing[] = "settings.{$group}.{$definition->key}";
            }
        }
    }

    expect($missing)->toBe([]);
})->with(['bn', 'en']);
