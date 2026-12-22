<?php

namespace App\Http\Resources\Public;

use App\Support\Locale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Small helpers for bilingual reference data and uploaded files.
 */
final class Localized
{
    /**
     * The model's name in the current locale, falling back to the other language.
     */
    public static function name(?Model $model, string $prefix = 'name'): ?string
    {
        if ($model === null) {
            return null;
        }

        return self::pick($model->getAttribute("{$prefix}_bn"), $model->getAttribute("{$prefix}_en"));
    }

    /**
     * The Bangla or English text for the current locale, falling back to the other.
     */
    public static function pick(mixed $bangla, mixed $english): ?string
    {
        $preferred = Locale::current() === 'en' ? [$english, $bangla] : [$bangla, $english];

        foreach ($preferred as $text) {
            if (is_string($text) && $text !== '') {
                return $text;
            }
        }

        return null;
    }

    /**
     * Public URL of a file on the configured uploads disk.
     */
    public static function fileUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk(config('varatiya.uploads.disk'))->url($path);
    }

    /**
     * A number with Bangla digits when the locale is Bangla.
     */
    public static function number(int|string $value): string
    {
        $text = (string) $value;

        return Locale::current() === 'bn'
            ? strtr($text, array_combine(str_split('0123456789'), mb_str_split('০১২৩৪৫৬৭৮৯')))
            : $text;
    }
}
