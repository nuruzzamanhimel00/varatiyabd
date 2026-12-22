<?php

namespace App\Services\Seo;

/**
 * The static information pages (SRS 19.1). One place lists their slugs and
 * route names so the routes, the sitemap and the tests cannot drift apart.
 */
final class StaticPages
{
    /**
     * Page slug (URL path without the leading slash) => route name.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'about' => 'pages.about',
            'contact' => 'pages.contact',
            'help' => 'pages.help',
            'faq' => 'pages.faq',
            'how-it-works' => 'pages.how-it-works',
            'safety' => 'pages.safety',
            'terms' => 'pages.terms',
            'privacy' => 'pages.privacy',
        ];
    }

    /**
     * Pages whose text is a draft that still needs a legal review.
     *
     * @return list<string>
     */
    public static function legalDrafts(): array
    {
        return ['terms', 'privacy'];
    }

    public static function exists(string $slug): bool
    {
        return array_key_exists($slug, self::all());
    }
}
