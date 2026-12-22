<?php

require_once __DIR__.'/helpers.php';

/*
 * Server-side translations (lang/<locale>/*.php). English is the reference
 * set; every key must exist in Bangla with the same :placeholders.
 */

it('has a Bangla file for every English lang file', function () {
    $missing = array_values(array_diff(array_keys(i18nLangFiles('en')), array_keys(i18nLangFiles('bn'))));

    expect($missing)->toBe([], i18nReport('Missing lang/bn files:', array_map(fn (string $file): string => "lang/bn/{$file}.php", $missing)));
});

it('has every English key in the Bangla lang files', function () {
    $bangla = i18nLangFiles('bn');
    $missing = [];

    foreach (i18nLangFiles('en') as $file => $messages) {
        foreach (array_keys($messages) as $key) {
            if (! isset($bangla[$file][$key])) {
                $missing[] = "{$file}.{$key}";
            }
        }
    }

    expect($missing)->toBe([], i18nReport('Keys in lang/en missing from lang/bn:', $missing));
});

it('has no Bangla key that English lacks (except validation attributes)', function () {
    $english = i18nLangFiles('en');
    $extra = [];

    foreach (i18nLangFiles('bn') as $file => $messages) {
        foreach (array_keys($messages) as $key) {
            if ($file === 'validation' && str_starts_with($key, 'attributes.')) {
                continue;
            }

            if (! isset($english[$file][$key])) {
                $extra[] = "{$file}.{$key}";
            }
        }
    }

    expect($extra)->toBe([], i18nReport('Keys in lang/bn that have no English counterpart:', $extra));
});

it('keeps the same :placeholders in Bangla and English', function () {
    $bangla = i18nLangFiles('bn');
    $mismatched = [];

    foreach (i18nLangFiles('en') as $file => $messages) {
        foreach ($messages as $key => $text) {
            if (isset($bangla[$file][$key]) && i18nPlaceholders($text) !== i18nPlaceholders($bangla[$file][$key])) {
                $mismatched[] = "{$file}.{$key}: [".implode(',', i18nPlaceholders($text)).'] vs ['.implode(',', i18nPlaceholders($bangla[$file][$key])).']';
            }
        }
    }

    expect($mismatched)->toBe([], i18nReport('Placeholder mismatch between bn and en:', $mismatched));
});

it('has no empty translations', function (string $locale) {
    $empty = [];

    foreach (i18nLangFiles($locale) as $file => $messages) {
        foreach ($messages as $key => $text) {
            if (trim($text) === '') {
                $empty[] = "{$file}.{$key}";
            }
        }
    }

    expect($empty)->toBe([], i18nReport("Empty strings in lang/{$locale}:", $empty));
})->with(['bn', 'en']);

it('translates the Laravel defaults into Bangla script', function () {
    $validation = i18nLangFiles('bn')['validation'];

    foreach (['required', 'email', 'min.string', 'max.file', 'unique', 'confirmed'] as $key) {
        expect($validation[$key])->toMatch('/[\x{0980}-\x{09FF}]/u');
    }
});

it('uses a defined key for every literal translation key in app/', function () {
    /**
     * Keys that are intentionally not in the lang files: none right now. Add a
     * "key => reason" entry here (never silently) if one is ever needed.
     *
     * @var array<string, string> $ignored
     */
    $ignored = [];

    $known = [];

    foreach (i18nLangFiles('en') as $file => $messages) {
        foreach (array_keys($messages) as $key) {
            $path = $file.'.'.$key;
            $segments = explode('.', $path);

            // A key is valid as a leaf and as any group prefix of a leaf.
            for ($length = 1; $length <= count($segments); $length++) {
                $known[implode('.', array_slice($segments, 0, $length))] = true;
            }
        }
    }

    $missing = [];
    $scanned = 0;

    foreach (i18nSourceFiles(app_path(), ['php']) as $file) {
        $source = (string) file_get_contents($file);

        preg_match_all('/(?<![A-Za-z0-9_>$])(?:__|trans|trans_choice|Lang::get|Lang::choice)\(\s*([\'"])([^\'"$]+?)\1/', $source, $matches);

        foreach ($matches[2] as $key) {
            // `__('group.prefix.'.$variable)`: the dynamic tail cannot be checked, the group must exist.
            $key = rtrim($key, '.');
            $scanned++;

            if (isset($ignored[$key]) || isset($known[$key])) {
                continue;
            }

            $missing[] = $key.'  ('.str_replace(str_replace('\\', '/', base_path()).'/', '', $file).')';
        }
    }

    expect($scanned)->toBeGreaterThan(30, 'The __() scan found almost nothing: is the regex broken?');
    expect($missing)->toBe([], i18nReport('Translation keys used in app/ but not defined in lang/en:', array_values(array_unique($missing))));
});

it('defines every Bangla key used by the server in bn too', function () {
    $english = i18nLangFiles('en');
    $bangla = i18nLangFiles('bn');

    foreach (array_keys($english) as $file) {
        expect($bangla)->toHaveKey($file);
    }
});
