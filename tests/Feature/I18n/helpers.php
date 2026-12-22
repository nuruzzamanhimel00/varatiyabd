<?php

/**
 * Shared helpers of the i18n completeness suite.
 */

/**
 * Flatten a nested lang array into dotted keys (list items use their index).
 *
 * @param  array<array-key, mixed>  $messages
 * @return array<string, string>
 */
function i18nFlatten(array $messages, string $prefix = ''): array
{
    $flat = [];

    foreach ($messages as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        if (is_array($value)) {
            $flat += i18nFlatten($value, $path);
        } else {
            $flat[$path] = (string) $value;
        }
    }

    return $flat;
}

/**
 * Every `lang/<locale>/*.php` file as namespace => flattened messages.
 *
 * @return array<string, array<string, string>>
 */
function i18nLangFiles(string $locale): array
{
    $files = [];

    foreach (glob(lang_path($locale).'/*.php') ?: [] as $path) {
        $files[basename($path, '.php')] = i18nFlatten(require $path);
    }

    ksort($files);

    return $files;
}

/**
 * Flat dictionaries of `resources/js/i18n`: name => [locale => [key => text]].
 * `base` is bn.json/en.json, every module is `modules/<name>.<locale>.json`.
 *
 * @return array<string, array<string, array<string, string>>>
 */
function i18nJsonDictionaries(): array
{
    $dictionaries = [];
    $root = resource_path('js/i18n');

    foreach (['bn', 'en'] as $locale) {
        $dictionaries['base'][$locale] = json_decode((string) file_get_contents("{$root}/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);

        foreach (glob("{$root}/modules/*.{$locale}.json") ?: [] as $path) {
            $name = basename($path, ".{$locale}.json");
            $dictionaries[$name][$locale] = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        }
    }

    ksort($dictionaries);

    return $dictionaries;
}

/**
 * The `:placeholder` names of a message, sorted.
 *
 * @return list<string>
 */
function i18nPlaceholders(string $message): array
{
    preg_match_all('/:([A-Za-z_][A-Za-z0-9_]*)/', $message, $matches);

    $names = array_values(array_unique($matches[1]));
    sort($names);

    return $names;
}

/**
 * PHP and TSX source files under a directory, skipping generated code.
 *
 * @param  list<string>  $extensions
 * @param  list<string>  $skip  Path fragments to skip.
 * @return list<string>
 */
function i18nSourceFiles(string $directory, array $extensions, array $skip = []): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if (! in_array($file->getExtension(), $extensions, true)) {
            continue;
        }

        foreach ($skip as $fragment) {
            if (str_contains($path, $fragment)) {
                continue 2;
            }
        }

        $files[] = $path;
    }

    sort($files);

    return $files;
}

/**
 * A readable failure message listing at most 40 items.
 *
 * @param  list<string>  $items
 */
function i18nReport(string $heading, array $items): string
{
    $shown = array_slice($items, 0, 40);
    $more = count($items) > 40 ? "\n  ... and ".(count($items) - 40).' more' : '';

    return $heading."\n  ".implode("\n  ", $shown).$more;
}
