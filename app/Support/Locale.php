<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Locale helpers. Bangla is served at the URL root, English under `/en`
 * (routes are registered twice; the English copies are named `en.*`).
 */
final class Locale
{
    public static function default(): string
    {
        return config('varatiya.default_locale');
    }

    /**
     * @return array<int, string>
     */
    public static function supported(): array
    {
        return config('varatiya.locales');
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::supported(), true);
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    /**
     * Resolve a named route in the current (or given) locale.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $name, array $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        $locale ??= self::current();

        if ($locale !== self::default()) {
            $localized = $locale.'.'.$name;

            if (Route::has($localized)) {
                $name = $localized;
            }
        }

        return route($name, $parameters, $absolute);
    }

    /**
     * Prefix a root-relative path with the locale segment where needed.
     */
    public static function path(string $path, ?string $locale = null): string
    {
        $locale ??= self::current();
        $path = '/'.ltrim($path, '/');

        if ($locale === self::default()) {
            return $path;
        }

        return $path === '/' ? '/'.$locale : '/'.$locale.$path;
    }

    /**
     * Render a number with the digits of the current locale (Bangla digits in `bn`).
     */
    public static function digits(int|string $number): string
    {
        $text = (string) $number;

        return self::current() === 'bn'
            ? strtr($text, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'])
            : $text;
    }
}
