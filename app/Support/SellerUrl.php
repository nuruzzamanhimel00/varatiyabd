<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Public seller profile URLs: `/sellers/{id}-{slug-of-name}`. The leading id
 * identifies the seller; the slug is cosmetic and redirected to canonical.
 * A name that has no usable slug leaves the bare id as the segment.
 */
final class SellerUrl
{
    private const SLUG_LIMIT = 60;

    /**
     * The `{id}-{slug}` route segment for a seller.
     */
    public static function segment(User $user): string
    {
        $slug = trim(mb_substr(Str::slug($user->name), 0, self::SLUG_LIMIT), '-');

        return $slug === '' ? (string) $user->id : $user->id.'-'.$slug;
    }

    /**
     * The seller id from an `{id}` or `{id}-{slug}` segment, or null when malformed.
     */
    public static function idFrom(string $segment): ?int
    {
        if (preg_match('/^([1-9][0-9]{0,18})(?:-.*)?$/s', $segment, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Whether the segment is exactly the canonical segment of the seller.
     */
    public static function isCanonical(string $segment, User $user): bool
    {
        return $segment === self::segment($user);
    }

    /**
     * The profile URL in the given (or current) locale.
     */
    public static function url(User $user, bool $absolute = true, ?string $locale = null): string
    {
        return Locale::route('sellers.show', ['seller' => self::segment($user)], $absolute, $locale);
    }
}
