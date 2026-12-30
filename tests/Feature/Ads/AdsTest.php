<?php

use App\Models\User;
use App\Services\Ads;
use App\Services\Map\MapSettings;
use App\Services\Settings;
use App\Support\Settings\Groups\AdsGroup;
use App\Support\Settings\SettingsRegistry;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

/**
 * @param  array<string, mixed>  $values
 */
function adsConfigure(array $values): void
{
    app(Settings::class)->update('ads', $values);
}

function adsCspPolicy(): string
{
    return (string) test()->get('/login')->headers->get('Content-Security-Policy-Report-Only');
}

describe('settings group', function (): void {
    it('declares the enabled switch, publisher id and a trio for every placement', function (): void {
        $keys = collect(SettingsRegistry::group('ads'))->pluck('key')->all();

        expect($keys)->toContain('enabled', 'publisher_id')
            ->and($keys)->toHaveCount(2 + count(AdsGroup::PLACEMENTS) * 3);

        foreach (AdsGroup::PLACEMENTS as $placement) {
            expect($keys)->toContain("{$placement}_enabled", "{$placement}_slot", "{$placement}_device");
        }
    });

    it('keeps ads off by default and never duplicates them into the public settings prop', function (): void {
        $settings = app(Settings::class);

        expect($settings->get('ads', 'enabled'))->toBeFalse()
            ->and($settings->get('ads', 'publisher_id'))->toBeNull()
            ->and($settings->get('ads', 'home_after_hero_enabled'))->toBeTrue()
            ->and($settings->get('ads', 'home_after_hero_device'))->toBe('all')
            ->and($settings->publicSettings())->not->toHaveKey('ads');
    });

    it('accepts well-formed values', function (): void {
        adsConfigure([
            'enabled' => true,
            'publisher_id' => 'ca-pub-1234567890123456',
            'home_after_hero_slot' => '1234567890',
            'home_after_hero_device' => 'desktop',
            'listing_sidebar_device' => 'mobile',
        ]);

        expect(app(Settings::class)->get('ads', 'publisher_id'))->toBe('ca-pub-1234567890123456')
            ->and(app(Settings::class)->get('ads', 'home_after_hero_device'))->toBe('desktop');
    });

    it('rejects malformed values', function (string $key, string $value): void {
        adsConfigure([$key => $value]);
    })->throws(ValidationException::class)->with([
        'publisher without prefix' => ['publisher_id', '1234567890123456'],
        'publisher too short' => ['publisher_id', 'ca-pub-123'],
        'publisher with letters' => ['publisher_id', 'ca-pub-12345abcde12345'],
        'slot with letters' => ['article_end_slot', '12ab34567'],
        'slot too short' => ['article_end_slot', '1234'],
        'slot too long' => ['article_end_slot', '123456789012345678901'],
        'unknown device' => ['details_sidebar_device', 'tablet'],
    ]);

    it('is editable by an admin through the generic settings screen', function (): void {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings/ads')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('group', 'ads')
                ->has('fields', 2 + count(AdsGroup::PLACEMENTS) * 3));

        $this->actingAs($admin)
            ->put('/admin/settings/ads', ['values' => ['publisher_id' => 'bad']])
            ->assertSessionHasErrors('publisher_id');
    });
});

describe('shared ads prop', function (): void {
    it('is null by default', function (): void {
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('ads', null));
    });

    it('is null when ads are on but no publisher id exists', function (): void {
        adsConfigure(['enabled' => true, 'home_after_hero_slot' => '1234567890']);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('ads', null));
    });

    it('is null when a publisher id exists but ads are off', function (): void {
        adsConfigure(['publisher_id' => 'ca-pub-1234567890123456', 'home_after_hero_slot' => '1234567890']);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('ads', null));
    });

    it('lists only enabled placements that have a slot id', function (): void {
        adsConfigure([
            'enabled' => true,
            'publisher_id' => 'ca-pub-1234567890123456',
            'home_after_hero_slot' => '1234567890',
            'home_after_hero_device' => 'desktop',
            'article_end_slot' => '99999',
            'details_sidebar_slot' => '5555555',
            'details_sidebar_enabled' => false,
        ]);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('ads.publisher_id', 'ca-pub-1234567890123456')
            ->where('ads.placements.home_after_hero', ['slot' => '1234567890', 'device' => 'desktop'])
            ->where('ads.placements.article_end', ['slot' => '99999', 'device' => 'all'])
            ->missing('ads.placements.details_sidebar')
            ->missing('ads.placements.listing_sidebar'));
    });

    it('is cheap to build and reflects a change at once', function (): void {
        $ads = app(Ads::class);

        expect($ads->shared())->toBeNull();

        adsConfigure(['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

        expect($ads->shared())->toBe(['publisher_id' => 'ca-pub-1234567890123456', 'placements' => []]);
    });
});

describe('ads.txt', function (): void {
    it('is 404 while ads are off or unconfigured', function (): void {
        $this->get('/ads.txt')->assertNotFound();

        adsConfigure(['enabled' => true]);
        $this->get('/ads.txt')->assertNotFound();

        adsConfigure(['enabled' => false, 'publisher_id' => 'ca-pub-1234567890123456']);
        $this->get('/ads.txt')->assertNotFound();
    });

    it('serves the authorised-seller line as cacheable plain text', function (): void {
        adsConfigure(['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

        $response = $this->get('/ads.txt')->assertOk();

        expect($response->getContent())->toBe("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n")
            ->and($response->headers->get('Content-Type'))->toStartWith('text/plain')
            ->and($response->headers->get('Cache-Control'))->toContain('max-age=3600')->toContain('public');
    });

    it('exists only at the site root', function (): void {
        adsConfigure(['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

        $this->get('/en/ads.txt')->assertNotFound();
    });
});

describe('content security policy', function (): void {
    it('is unchanged while ads are off', function (): void {
        $tiles = implode(' ', MapSettings::providerOrigins());

        expect(adsCspPolicy())->toBe(implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data: blob: {$tiles}",
            "media-src 'self' blob:",
            "connect-src 'self' {$tiles}",
            "worker-src 'self' blob:",
            "frame-src 'self' https://www.youtube-nocookie.com",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
    });

    it('stays unchanged when ads are on without a publisher id', function (): void {
        $before = adsCspPolicy();

        adsConfigure(['enabled' => true]);

        expect(adsCspPolicy())->toBe($before);
    });

    it('allows the ad hosts in the script, frame, image and connect directives when ads are on', function (): void {
        adsConfigure(['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

        $directives = collect(explode('; ', adsCspPolicy()))
            ->mapWithKeys(fn (string $directive): array => [strtok($directive, ' ') => $directive]);

        expect($directives['script-src'])->toContain('https://pagead2.googlesyndication.com', 'https://partner.googleadservices.com', 'https://www.googletagservices.com', "'self'")
            ->and($directives['frame-src'])->toContain("'self'", 'https://googleads.g.doubleclick.net', 'https://tpc.googlesyndication.com')
            ->and($directives['img-src'])->toContain('https://pagead2.googlesyndication.com', "'self'", 'data:')
            ->and($directives['connect-src'])->toContain('https://pagead2.googlesyndication.com', 'https://*.adtrafficquality.google')
            ->and($directives['frame-ancestors'])->toBe("frame-ancestors 'self'")
            ->and($directives['default-src'])->toBe("default-src 'self'");
    });

    it('keeps the report-only, enforce and off modes when ads are on', function (): void {
        adsConfigure(['enabled' => true, 'publisher_id' => 'ca-pub-1234567890123456']);

        config(['varatiya.csp_mode' => 'enforce']);
        $enforced = $this->get('/login');
        expect($enforced->headers->get('Content-Security-Policy'))->toContain('googlesyndication')
            ->and($enforced->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();

        config(['varatiya.csp_mode' => 'off']);
        $off = $this->get('/login');
        expect($off->headers->has('Content-Security-Policy'))->toBeFalse()
            ->and($off->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
    });
});
