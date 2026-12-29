<?php

namespace App\Support;

/**
 * Plain text kept in both site languages, as the CMS stores it (`{bn, en}`).
 */
final class BilingualText
{
    public const LOCALES = ['bn', 'en'];

    /**
     * The saved text, else the built-in one (`$default` is a lang key), else the other language.
     *
     * @return array{bn: string, en: string}
     */
    public static function merge(mixed $saved, ?string $default = null): array
    {
        $text = [];

        foreach (self::LOCALES as $locale) {
            $value = is_array($saved) && is_string($saved[$locale] ?? null) ? trim($saved[$locale]) : '';

            if ($value === '' && $default !== null) {
                $builtIn = trans($default, [], $locale);
                $value = is_string($builtIn) ? $builtIn : '';
            }

            $text[$locale] = $value;
        }

        return [
            'bn' => $text['bn'] !== '' ? $text['bn'] : $text['en'],
            'en' => $text['en'] !== '' ? $text['en'] : $text['bn'],
        ];
    }

    /**
     * @return 'bn'|'en'
     */
    public static function locale(): string
    {
        return Locale::current() === 'en' ? 'en' : 'bn';
    }
}
