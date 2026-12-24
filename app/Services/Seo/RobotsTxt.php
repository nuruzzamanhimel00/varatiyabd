<?php

namespace App\Services\Seo;

/**
 * Builds the body of `/robots.txt`.
 *
 * Production allows the public site and blocks private areas, APIs and the
 * auth screens; every other environment blocks everything so staging and
 * preview copies never get indexed.
 */
final class RobotsTxt
{
    /**
     * Path prefixes crawlers must not fetch. Each one is also blocked under `/en`.
     *
     * @var list<string>
     */
    public const PRIVATE_PREFIXES = [
        '/admin',
        '/dashboard',
        '/my-',
        '/account',
        '/notifications',
        '/profile',
        '/settings',
        '/password',
        '/map-search/data',
        '/map-search/markers',
        '/map-search/cards',
        '/map/',
        '/reference',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/email',
        '/logout',
    ];

    public function render(bool $production): string
    {
        $lines = ['User-agent: *'];

        if (! $production) {
            return implode("\n", [...$lines, 'Disallow: /'])."\n";
        }

        foreach (['', '/en'] as $locale) {
            foreach (self::PRIVATE_PREFIXES as $prefix) {
                $lines[] = 'Disallow: '.$locale.$prefix;
            }
        }

        $lines[] = 'Allow: /';
        $lines[] = '';
        $lines[] = 'Sitemap: '.SeoData::absolute('/sitemap.xml');

        return implode("\n", $lines)."\n";
    }
}
