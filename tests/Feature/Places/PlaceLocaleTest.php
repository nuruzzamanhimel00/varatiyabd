<?php

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;

/**
 * @return array<string, string>
 */
function placesDictionary(string $locale): array
{
    return json_decode((string) file_get_contents(resource_path("js/i18n/modules/places.{$locale}.json")), true, 512, JSON_THROW_ON_ERROR);
}

it('names every category, status and source in both languages', function (): void {
    foreach (['bn', 'en'] as $locale) {
        $dictionary = placesDictionary($locale);

        foreach (PlaceCategory::cases() as $case) {
            expect($dictionary)->toHaveKey("places.category.{$case->value}");
        }

        foreach (PlaceStatus::cases() as $case) {
            expect($dictionary)->toHaveKey("places.status.{$case->value}");
        }

        foreach (PlaceSource::cases() as $case) {
            expect($dictionary)->toHaveKey("places.source.{$case->value}");
        }
    }
});

it('has Bangla category names rather than English fallbacks', function (): void {
    $bangla = placesDictionary('bn');

    foreach (PlaceCategory::cases() as $case) {
        expect(preg_match('/[\x{0980}-\x{09FF}]/u', $bangla["places.category.{$case->value}"]))->toBe(1, $case->value);
    }
});

it('translates every places.* key the pages use', function (): void {
    $english = placesDictionary('en');
    $missing = [];

    foreach (['pages/admin/places', 'pages/dashboard/places', 'components/places'] as $directory) {
        foreach (glob(resource_path("js/{$directory}/*.tsx")) ?: [] as $file) {
            preg_match_all("/t\(\s*['`](places\.[A-Za-z0-9_.]+)['`]/", (string) file_get_contents($file), $matches);

            foreach ($matches[1] as $key) {
                if (! array_key_exists($key, $english)) {
                    $missing[] = basename($file).': '.$key;
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

it('labels every place audit action and in-app notification', function (): void {
    $dashboard = json_decode((string) file_get_contents(resource_path('js/i18n/modules/dashboard.bn.json')), true, 512, JSON_THROW_ON_ERROR);

    foreach (['created', 'updated', 'verified', 'rejected', 'archived', 'restored', 'visibility_changed', 'import_previewed', 'imported', 'suggested', 'withdrawn'] as $action) {
        expect($dashboard)->toHaveKey("activity.place.{$action}");
    }

    expect(placesDictionary('bn'))->toHaveKeys(['notifications.place.suggested.title', 'notifications.place.suggested.body', 'email.type.place.suggested', 'nav.admin.places']);
});

it('has the server messages in both languages', function (): void {
    foreach (['bn', 'en'] as $locale) {
        app()->setLocale($locale);

        expect(__('places.errors.confirm_duplicate'))->not->toBe('places.errors.confirm_duplicate')
            ->and(__('places.flash.imported', ['count' => 3]))->toContain('3')
            ->and(__('places.import.errors.header', ['columns' => 'a, b']))->toContain('a, b');
    }
});
