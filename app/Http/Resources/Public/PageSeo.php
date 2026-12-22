<?php

namespace App\Http\Resources\Public;

use App\Support\Locale;

/**
 * Builds the `seo` page prop (title, description, canonical, robots, Open Graph
 * image, hreflang alternates and optional JSON-LD) rendered by the `Seo`
 * React component. Reused by every public page.
 */
final class PageSeo
{
    /**
     * @param  array<string, mixed>  $routeParameters
     * @param  array<string, mixed>  $query  Query string that belongs to the canonical URL (e.g. `page`).
     * @param  array<string, mixed>|null  $jsonLd
     * @return array{title: string, description: string, canonical: string, robots: string, image: string|null, type: string, alternates: list<array{hreflang: string, href: string}>, json_ld: array<string, mixed>|null}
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
    ): array {
        $suffix = $query === [] ? '' : '?'.http_build_query($query);

        $alternates = [];

        foreach (Locale::supported() as $locale) {
            $alternates[] = [
                'hreflang' => $locale,
                'href' => Locale::route($routeName, $routeParameters, true, $locale).$suffix,
            ];
        }

        $alternates[] = [
            'hreflang' => 'x-default',
            'href' => Locale::route($routeName, $routeParameters, true, Locale::default()).$suffix,
        ];

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => Locale::route($routeName, $routeParameters, true).$suffix,
            'robots' => $noindex ? 'noindex,follow' : 'index,follow',
            'image' => $image === null ? null : url($image),
            'type' => $type,
            'alternates' => $alternates,
            'json_ld' => $jsonLd,
        ];
    }

    /**
     * The page title as sent to the client. The Inertia app appends the app
     * name (" - VaratiyaBD") itself, so none is added here.
     */
    public static function title(string $title): string
    {
        return $title;
    }
}
