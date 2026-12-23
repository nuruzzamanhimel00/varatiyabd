<?php

namespace App\Services\Seo;

use App\Services\Settings;
use App\Support\Locale;

/**
 * The single builder of the `seo` page prop (title, description, robots,
 * canonical, hreflang alternates, Open Graph / Twitter data and optional
 * JSON-LD). It is rendered twice from the same data: server-side in the Blade
 * head (so crawlers without JavaScript see it) and by the `Seo` React
 * component (so client-side visits keep it in step).
 *
 * A page that does not pass a `seo` prop is private (auth, dashboard, admin)
 * and gets `noindex,nofollow` from the Blade head.
 *
 * @phpstan-type SeoAlternate array{hreflang: string, href: string}
 * @phpstan-type SeoPayload array{
 *     title: string,
 *     description: string,
 *     canonical: string,
 *     robots: string,
 *     image: string|null,
 *     type: string,
 *     alternates: list<array{hreflang: string, href: string}>,
 *     json_ld: array<string, mixed>|null,
 *     site_name: string,
 *     og_locale: string,
 *     og_locale_alternates: list<string>,
 * }
 */
final class SeoData
{
    /**
     * Facebook / Open Graph locale codes per supported app locale.
     *
     * @var array<string, string>
     */
    private const OG_LOCALES = ['bn' => 'bn_BD', 'en' => 'en_US'];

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
        $suffix = $query === [] ? '' : '?'.http_build_query($query);
        $current = Locale::current();

        $alternates = [];

        foreach (Locale::supported() as $locale) {
            $alternates[] = [
                'hreflang' => $locale,
                'href' => self::routeUrl($routeName, $routeParameters, $locale).$suffix,
            ];
        }

        $alternates[] = [
            'hreflang' => 'x-default',
            'href' => self::routeUrl($routeName, $routeParameters, Locale::default()).$suffix,
        ];

        $ogLocale = self::OG_LOCALES[$current] ?? self::OG_LOCALES[Locale::default()];

        // Site-wide defaults from the admin SEO settings, used only when the page gave none.
        $settings = app(Settings::class);
        $fallbackDescription = $settings->string('seo', 'meta_description_'.($current === 'en' ? 'en' : 'bn'));
        $description = trim($description) === '' ? (string) $fallbackDescription : $description;
        $image ??= $settings->string('seo', 'og_default_image_url');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => self::routeUrl($routeName, $routeParameters, $current).$suffix,
            'robots' => ($noindex ? 'noindex' : 'index').','.($nofollow ? 'nofollow' : 'follow'),
            'image' => $image === null ? null : self::absolute($image),
            'type' => $type,
            'alternates' => $alternates,
            'json_ld' => $jsonLd,
            'site_name' => (string) config('app.name'),
            'og_locale' => $ogLocale,
            'og_locale_alternates' => array_values(array_filter(
                self::OG_LOCALES,
                fn (string $code): bool => $code !== $ogLocale,
            )),
        ];
    }

    /**
     * Absolute URL of a named route in a locale, rooted at `config('app.url')`
     * so canonical, hreflang and sitemap URLs never depend on the request host.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function routeUrl(string $name, array $parameters = [], ?string $locale = null): string
    {
        return self::absolute(Locale::route($name, $parameters, false, $locale));
    }

    /**
     * A root-relative path (or an already absolute URL) as an absolute URL
     * rooted at `config('app.url')`.
     */
    public static function absolute(string $pathOrUrl): string
    {
        if (preg_match('#^https?://#i', $pathOrUrl) === 1) {
            return $pathOrUrl;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($pathOrUrl, '/');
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
