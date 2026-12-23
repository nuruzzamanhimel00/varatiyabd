<?php

use Illuminate\Support\Arr;

function savedSearchJson(string $locale): array
{
    return json_decode((string) file_get_contents(resource_path("js/i18n/modules/saved_searches.{$locale}.json")), true, 512, JSON_THROW_ON_ERROR);
}

it('has the same frontend keys in English and Bangla, with real Bangla text', function (): void {
    $english = savedSearchJson('en');
    $bangla = savedSearchJson('bn');

    expect(array_keys($bangla))->toEqualCanonicalizing(array_keys($english));

    foreach ($bangla as $key => $value) {
        expect(preg_match('/[\x{0980}-\x{09FF}]/u', $value))->toBe(1, "Bangla text missing for {$key}");
    }
});

it('keeps :placeholders identical across languages', function (): void {
    $english = savedSearchJson('en');
    $bangla = savedSearchJson('bn');

    foreach ($english as $key => $value) {
        preg_match_all('/:([A-Za-z_]+)/', $value, $en);
        preg_match_all('/:([A-Za-z_]+)/', $bangla[$key], $bn);

        expect($bn[1])->toEqualCanonicalizing($en[1], $key);
    }
});

it('has the same server translation keys and placeholders in English and Bangla', function (): void {
    $english = Arr::dot(require lang_path('en/saved_searches.php'));
    $bangla = Arr::dot(require lang_path('bn/saved_searches.php'));

    expect(array_keys($bangla))->toEqualCanonicalizing(array_keys($english));

    foreach ($english as $key => $value) {
        preg_match_all('/:([A-Za-z_]+)/', $value, $en);
        preg_match_all('/:([A-Za-z_]+)/', $bangla[$key], $bn);

        expect($bn[1])->toEqualCanonicalizing($en[1], $key);
    }
});

it('translates the digest notification for the notification centre', function (): void {
    foreach (['en', 'bn'] as $locale) {
        expect(savedSearchJson($locale))->toHaveKeys([
            'notifications.saved_search.digest.title',
            'notifications.saved_search.digest.body',
        ]);
    }
});
