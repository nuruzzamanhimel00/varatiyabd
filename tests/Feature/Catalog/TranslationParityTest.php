<?php

use Illuminate\Support\Arr;

it('has the same server translation keys in English and Bangla', function (): void {
    $english = require lang_path('en/catalog.php');
    $bangla = require lang_path('bn/catalog.php');

    expect(array_keys(Arr::dot($bangla)))->toEqualCanonicalizing(array_keys(Arr::dot($english)));

    foreach (Arr::dot($bangla) as $key => $value) {
        expect($value)->not->toBe('', $key);
    }
});

it('has the same frontend translation keys in English and Bangla', function (): void {
    $english = json_decode((string) file_get_contents(resource_path('js/i18n/modules/catalog.en.json')), true, 512, JSON_THROW_ON_ERROR);
    $bangla = json_decode((string) file_get_contents(resource_path('js/i18n/modules/catalog.bn.json')), true, 512, JSON_THROW_ON_ERROR);

    expect(array_keys($bangla))->toEqualCanonicalizing(array_keys($english));

    foreach ($bangla as $key => $value) {
        expect(preg_match('/[\x{0980}-\x{09FF}]/u', $value))->toBe(1, "Bangla text missing for {$key}");
    }
});

it('keeps :placeholders identical across languages', function (): void {
    $english = json_decode((string) file_get_contents(resource_path('js/i18n/modules/catalog.en.json')), true, 512, JSON_THROW_ON_ERROR);
    $bangla = json_decode((string) file_get_contents(resource_path('js/i18n/modules/catalog.bn.json')), true, 512, JSON_THROW_ON_ERROR);

    foreach ($english as $key => $value) {
        preg_match_all('/:([A-Za-z_]+)/', $value, $en);
        preg_match_all('/:([A-Za-z_]+)/', $bangla[$key], $bn);

        expect($bn[1])->toEqualCanonicalizing($en[1], $key);
    }
});
