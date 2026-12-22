<?php

namespace App\Http\Resources\Public;

use App\Services\Seo\SeoData;

/**
 * Builds the `seo` page prop used by every public page. Kept as the stable
 * entry point of the discovery pages; the work is done by {@see SeoData}.
 *
 * @phpstan-import-type SeoPayload from SeoData
 */
final class PageSeo
{
    /**
     * @param  array<string, mixed>  $routeParameters
     * @param  array<string, mixed>  $query  Query string that belongs to the canonical URL (e.g. `page`).
     * @param  array<string, mixed>|null  $jsonLd
     * @return SeoPayload
     */
    public static function make(
        string $title,
        string $description,
        string $routeName,
        array $routeParameters = [],
        array $query = [],
        bool $noindex = false,
        ?string $image = null,
        ?array $jsonLd = null,
        string $type = 'website',
        bool $nofollow = false,
    ): array {
        return SeoData::make(
            title: $title,
            description: $description,
            routeName: $routeName,
            routeParameters: $routeParameters,
            query: $query,
            noindex: $noindex,
            image: $image,
            jsonLd: $jsonLd,
            type: $type,
            nofollow: $nofollow,
        );
    }

    /**
     * The page title as sent to the client.
     */
    public static function title(string $title): string
    {
        return SeoData::title($title);
    }
}
