<?php

use Illuminate\Support\Arr;

function dashboardJson(string $locale): array
{
    return json_decode((string) file_get_contents(resource_path("js/i18n/modules/dashboard.{$locale}.json")), true, 512, JSON_THROW_ON_ERROR);
}

it('has the same frontend keys in English and Bangla, with real Bangla text', function (): void {
    $english = dashboardJson('en');
    $bangla = dashboardJson('bn');

    expect(array_keys($bangla))->toEqualCanonicalizing(array_keys($english));

    foreach ($bangla as $key => $value) {
        expect(preg_match('/[\x{0980}-\x{09FF}]|^English$/u', $value))->toBe(1, "Bangla text missing for {$key}");
    }
});

it('keeps :placeholders identical across languages', function (): void {
    $english = dashboardJson('en');
    $bangla = dashboardJson('bn');

    foreach ($english as $key => $value) {
        preg_match_all('/:([A-Za-z_]+)/', $value, $en);
        preg_match_all('/:([A-Za-z_]+)/', $bangla[$key], $bn);

        expect($bn[1])->toEqualCanonicalizing($en[1], $key);
    }
});

it('has the same server translation keys in English and Bangla', function (): void {
    $english = require lang_path('en/dashboard.php');
    $bangla = require lang_path('bn/dashboard.php');

    expect(array_keys(Arr::dot($bangla)))->toEqualCanonicalizing(array_keys(Arr::dot($english)));
});

it('labels every audit action the application writes', function (): void {
    $english = dashboardJson('en');
    $actions = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        preg_match_all("/(?:ActivityLogger::log\\([^,]+,\\s*|recordChange\\([^,]+,\\s*)'([a-z_]+\\.[a-z_]+)'/", (string) file_get_contents($file->getPathname()), $matches);
        array_push($actions, ...$matches[1]);
    }

    expect($actions)->not->toBeEmpty();

    foreach (array_unique($actions) as $action) {
        expect($english)->toHaveKey("activity.{$action}");
    }
});
