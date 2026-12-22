<?php

require_once __DIR__.'/helpers.php';

/*
 * Front-end translations (resources/js/i18n): bn.json/en.json plus
 * modules/<name>.{bn,en}.json. Both languages must carry the same keys.
 */

it('has a bn and an en file for every dictionary', function () {
    $missing = [];

    foreach (i18nJsonDictionaries() as $name => $locales) {
        foreach (['bn', 'en'] as $locale) {
            if (! isset($locales[$locale])) {
                $missing[] = "{$name}.{$locale}.json";
            }
        }
    }

    expect($missing)->toBe([], i18nReport('Missing dictionary files:', $missing));
});

it('has the same keys in bn and en', function () {
    $problems = [];

    foreach (i18nJsonDictionaries() as $name => $locales) {
        $bn = array_keys($locales['bn'] ?? []);
        $en = array_keys($locales['en'] ?? []);

        foreach (array_diff($en, $bn) as $key) {
            $problems[] = "{$name}: \"{$key}\" is in en but not in bn";
        }

        foreach (array_diff($bn, $en) as $key) {
            $problems[] = "{$name}: \"{$key}\" is in bn but not in en";
        }
    }

    expect($problems)->toBe([], i18nReport('Dictionary keys differ between bn and en:', $problems));
});

it('keeps the same :placeholders in bn and en', function () {
    $problems = [];

    foreach (i18nJsonDictionaries() as $name => $locales) {
        foreach ($locales['en'] ?? [] as $key => $text) {
            $bangla = $locales['bn'][$key] ?? null;

            if ($bangla !== null && i18nPlaceholders($text) !== i18nPlaceholders($bangla)) {
                $problems[] = "{$name}: {$key} [".implode(',', i18nPlaceholders($text)).'] vs ['.implode(',', i18nPlaceholders($bangla)).']';
            }
        }
    }

    expect($problems)->toBe([], i18nReport('Placeholder mismatch between bn and en:', $problems));
});

it('has no empty strings', function () {
    $empty = [];

    foreach (i18nJsonDictionaries() as $name => $locales) {
        foreach ($locales as $locale => $messages) {
            foreach ($messages as $key => $text) {
                if (! is_string($text) || trim($text) === '') {
                    $empty[] = "{$name}.{$locale}: {$key}";
                }
            }
        }
    }

    expect($empty)->toBe([], i18nReport('Empty or non-string translations:', $empty));
});

it('does not define the same key in two dictionaries with different text', function () {
    $seen = [];
    $conflicts = [];

    foreach (i18nJsonDictionaries() as $name => $locales) {
        foreach ($locales as $locale => $messages) {
            foreach ($messages as $key => $text) {
                $id = "{$locale}:{$key}";

                if (isset($seen[$id]) && $seen[$id]['text'] !== $text) {
                    $conflicts[] = "{$key} ({$locale}): {$seen[$id]['name']} vs {$name}";
                }

                $seen[$id] ??= ['name' => $name, 'text' => $text];
            }
        }
    }

    expect($conflicts)->toBe([], i18nReport('Keys redefined with different text (the later file silently wins):', $conflicts));
});

it('defines every literal t() key used in resources/js', function () {
    /**
     * Keys that are intentionally missing: none. Add "key => reason" here
     * (never silently) if one is ever needed.
     *
     * @var array<string, string> $ignored
     */
    $ignored = [];

    $known = [];

    foreach (i18nJsonDictionaries() as $locales) {
        foreach ($locales as $messages) {
            $known += array_fill_keys(array_keys($messages), true);
        }
    }

    $missing = [];
    $scanned = 0;

    $files = i18nSourceFiles(resource_path('js'), ['ts', 'tsx'], ['/actions/', '/routes/', '/wayfinder/']);

    foreach ($files as $file) {
        $source = (string) file_get_contents($file);

        // t('key'), t("key"), t(`key`), translate(locale, 'key'), and `...Key: 'key'` config entries.
        preg_match_all('/(?<![A-Za-z0-9_$])t\(\s*([\'"`])([A-Za-z0-9_.\-]+)\1/', $source, $calls);
        preg_match_all('/\btranslate\(\s*[A-Za-z_.]+\s*,\s*([\'"`])([A-Za-z0-9_.\-]+)\1/', $source, $translated);
        preg_match_all('/\b[A-Za-z]*Key\s*:\s*([\'"`])([A-Za-z0-9_]+(?:\.[A-Za-z0-9_\-]+)+)\1/', $source, $configured);

        foreach ([...$calls[2], ...$translated[2], ...$configured[2]] as $key) {
            $scanned++;

            if (! isset($known[$key]) && ! isset($ignored[$key])) {
                $missing[] = $key.'  ('.str_replace(str_replace('\\', '/', base_path()).'/', '', $file).')';
            }
        }
    }

    expect($scanned)->toBeGreaterThan(200, 'The t() scan found almost nothing: is the regex broken?');
    expect($missing)->toBe([], i18nReport('t() keys used in resources/js but not defined in the dictionaries:', array_values(array_unique($missing))));
});
