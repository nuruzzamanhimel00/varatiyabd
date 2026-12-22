<?php

namespace App\Support;

use App\Models\Property;

/**
 * Public listing URLs: `/properties/{id}-{slug}`. The leading id is what
 * identifies the listing; the slug is cosmetic and redirected to canonical.
 */
final class PropertyUrl
{
    /**
     * The `{id}-{slug}` route segment for a listing.
     */
    public static function segment(Property $property): string
    {
        return $property->id.'-'.$property->slug;
    }

    /**
     * The listing id from an `{id}` or `{id}-{slug}` segment, or null when malformed.
     */
    public static function idFrom(string $segment): ?int
    {
        if (preg_match('/^([1-9][0-9]{0,18})(?:-.*)?$/s', $segment, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Whether the segment is exactly the canonical `{id}-{slug}` of the listing.
     */
    public static function isCanonical(string $segment, Property $property): bool
    {
        return $segment === self::segment($property);
    }

    /**
     * The details page URL in the given (or current) locale.
     */
    public static function url(Property $property, bool $absolute = true, ?string $locale = null): string
    {
        return Locale::route('properties.show', ['property' => self::segment($property)], $absolute, $locale);
    }
}
