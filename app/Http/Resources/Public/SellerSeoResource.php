<?php

namespace App\Http\Resources\Public;

use App\Models\User;
use App\Services\Seo\SeoData;
use App\Support\Locale;
use App\Support\SellerUrl;
use Illuminate\Support\Str;

/**
 * SEO metadata and `ProfilePage` JSON-LD for a seller profile. The structured
 * data repeats only what the page shows: never an email address or phone.
 * A profile with no public listings is `noindex`.
 *
 * @phpstan-import-type SeoPayload from \App\Services\Seo\SeoData
 */
final class SellerSeoResource
{
    /**
     * @param  array<string, mixed>|null  $aggregateRating  Only while the review module is on and approved reviews exist.
     * @return SeoPayload
     */
    public static function make(User $seller, int $activeCount, int $page, bool $thin, ?array $aggregateRating = null): array
    {
        $since = $seller->created_at === null ? '' : Locale::digits($seller->created_at->format('Y'));
        $count = Locale::digits($activeCount);
        $suffix = $page > 1 ? __('discovery.seo.pageSuffix', ['page' => Locale::digits($page)]) : '';

        $description = $activeCount > 0
            ? __('sellers.seo.description', ['name' => $seller->name, 'count' => $count, 'year' => $since])
            : __('sellers.seo.descriptionEmpty', ['name' => $seller->name, 'year' => $since]);

        $image = Localized::fileUrl($seller->avatar_path);

        return PageSeo::make(
            title: PageSeo::title(__('sellers.seo.title', ['name' => $seller->name]).$suffix),
            description: $description,
            routeName: 'sellers.show',
            routeParameters: ['seller' => SellerUrl::segment($seller)],
            query: $page > 1 ? ['page' => $page] : [],
            noindex: $activeCount === 0 || $thin,
            image: $image,
            jsonLd: self::jsonLd($seller, $image, $aggregateRating),
        );
    }

    /**
     * @param  array<string, mixed>|null  $aggregateRating
     * @return array<string, mixed>
     */
    private static function jsonLd(User $seller, ?string $image, ?array $aggregateRating): array
    {
        $person = array_filter([
            '@type' => 'Person',
            'name' => $seller->name,
            'description' => $seller->bio === null || trim($seller->bio) === ''
                ? null
                : Str::limit(trim((string) preg_replace('/\s+/u', ' ', $seller->bio)), 300),
            'image' => $image === null ? null : SeoData::absolute($image),
            'url' => SeoData::absolute(SellerUrl::url($seller, false)),
            'aggregateRating' => $aggregateRating,
        ], fn (mixed $value): bool => $value !== null);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            'url' => SeoData::absolute(SellerUrl::url($seller, false)),
            'dateCreated' => $seller->created_at?->toIso8601String(),
            'mainEntity' => $person,
        ], fn (mixed $value): bool => $value !== null);
    }
}
