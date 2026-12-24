<?php

use App\Models\User;
use App\Services\Map\MapSettings;
use App\Services\Settings;
use Illuminate\Testing\TestResponse;

function saveMapSettings(array $values): TestResponse
{
    return test()->actingAs(User::factory()->admin()->create())
        ->put('/admin/settings/map', ['values' => $values]);
}

it('keeps the previous behaviour until an admin changes something', function (): void {
    $map = app(MapSettings::class);

    expect($map->enabled())->toBeTrue()
        ->and($map->center())->toBe([23.8103, 90.4125])
        ->and($map->zoom())->toBe(11)
        ->and($map->radiusOptions())->toBe([1, 3, 5, 10, 15, 20, 30])
        ->and($map->defaultRadius())->toBe(10)
        ->and($map->defaultStyle())->toBe('street');
});

it('applies saved map settings to every page', function (): void {
    saveMapSettings([
        'center_lat' => '22.3569', 'center_lng' => '91.7832', 'zoom' => 13,
        'radius_options' => '8, 2,2, 25', 'default_radius' => 8,
    ])->assertSessionHasNoErrors();

    $this->get('/map-search')->assertInertia(fn ($page) => $page
        ->where('config.radiusOptions', [2, 8, 25])
        ->where('config.defaultRadius', 8)
        ->where('config.map.center', [22.3569, 91.7832])
        ->where('config.map.zoom', 13));
});

it('only accepts the radius options the admin configured', function (): void {
    saveMapSettings(['radius_options' => '2, 10'])->assertSessionHasNoErrors();

    $this->getJson('/map-search/data?lat=23.78&lng=90.41&radius=2')->assertOk();
    $this->getJson('/map-search/data?lat=23.78&lng=90.41&radius=5')->assertJsonValidationErrors('radius');
});

it('accepts Bangla digits in the radius list', function (): void {
    saveMapSettings(['radius_options' => '৫, ১০'])->assertSessionHasNoErrors();

    expect(app(MapSettings::class)->radiusOptions())->toBe([5, 10]);
});

it('rejects invalid map settings', function (array $values, string $field): void {
    saveMapSettings($values)->assertSessionHasErrors($field);

    expect(app(Settings::class)->isOverridden('map', $field))->toBeFalse();
})->with([
    'latitude outside Bangladesh' => [['center_lat' => '51.5'], 'center_lat'],
    'longitude is text' => [['center_lng' => 'Dhaka'], 'center_lng'],
    'zoom too high' => [['zoom' => 25], 'zoom'],
    'radius is zero' => [['radius_options' => '0, 10'], 'radius_options'],
    'radius too large' => [['radius_options' => '10, 500'], 'radius_options'],
    'radius is text' => [['radius_options' => 'ten'], 'radius_options'],
    'too many options' => [['radius_options' => '1,2,3,4,5,6,7,8,9,10,11'], 'radius_options'],
    'list without the stored default' => [['radius_options' => '1, 3'], 'radius_options'],
    'default not in the stored list' => [['default_radius' => 7], 'default_radius'],
    'default not in the submitted list' => [['radius_options' => '1, 3', 'default_radius' => 5], 'default_radius'],
    'unknown style' => [['default_style' => 'google'], 'default_style'],
]);

it('falls back to the closest option when the stored default is no longer listed', function (): void {
    saveMapSettings(['radius_options' => '2, 40', 'default_radius' => 40])->assertSessionHasNoErrors();
    saveMapSettings(['default_radius' => ''])->assertSessionHasNoErrors();

    expect(app(MapSettings::class)->defaultRadius())->toBe(2);
});

it('offers the satellite style only when its key is configured', function (): void {
    config(['varatiya.map.satellite.key' => null]);
    $this->get('/map-search')->assertInertia(fn ($page) => $page
        ->where('map.styles', ['street', 'light', 'dark', '3d', 'standard'])
        ->where('map.satellite', null));

    config(['varatiya.map.satellite.key' => 'browser key']);
    $this->get('/map-search')->assertInertia(fn ($page) => $page
        ->where('map.styles', ['street', 'light', 'dark', '3d', 'standard', 'satellite'])
        ->where('map.satellite.url', fn (string $url): bool => str_ends_with($url, 'token=browser%20key')));
});

it('hides switched-off styles and never leaves the visitor without a default', function (): void {
    saveMapSettings(['default_style' => 'dark', 'style_dark' => false, 'style_light' => false])->assertSessionHasNoErrors();

    $this->get('/map-search')->assertInertia(fn ($page) => $page
        ->where('map.styles', ['street', '3d', 'standard'])
        ->where('map.defaultStyle', 'street'));
});

it('opens the list with the same search while the map is switched off', function (): void {
    saveMapSettings(['enabled' => false])->assertSessionHasNoErrors();

    $this->get('/en/map-search?lat=23.78&lng=90.41&radius=5')->assertRedirect('/en/properties?lat=23.78&lng=90.41&radius=5');
    $this->getJson('/map-search/data')->assertNotFound();
    $this->get('/')->assertInertia(fn ($page) => $page->where('settings.map.enabled', false));
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('/map-search');
});

it('allows every configured map provider, and no other host, in the CSP', function (): void {
    config([
        'varatiya.map.vector.dark' => 'https://styles.example.com/dark.json',
        'varatiya.map.extra_origins' => 'https://fonts.example.com, not a url',
        'varatiya.map.satellite.key' => null,
    ]);

    $policy = (string) $this->get('/map-search')->headers->get('Content-Security-Policy-Report-Only');
    preg_match('/connect-src ([^;]+)/', $policy, $connect);

    expect($connect[1])->toBe("'self' https://tile.openstreetmap.org https://tiles.openfreemap.org https://styles.example.com https://fonts.example.com")
        ->and($policy)->toContain("worker-src 'self' blob:")
        ->not->toContain('arcgis');

    config(['varatiya.map.satellite.key' => 'k']);

    expect((string) $this->get('/map-search')->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain('https://ibasemaps-api.arcgis.com')
        ->not->toContain('token=');
});
