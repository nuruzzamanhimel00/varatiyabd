<?php

namespace App\Services\Seo;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use App\Services\Cms\CmsPages;
use App\Services\Map\MapSettings;
use App\Services\SellerProfile;
use App\Support\Locale;
use App\Support\PropertyUrl;
use App\Support\SellerUrl;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use XMLWriter;

/**
 * Generates `/sitemap.xml` (a single file, or an index plus `sitemap-N.xml`
 * parts past {@see self::DEFAULT_MAX_URLS} URLs).
 *
 * Content: home, listing and map pages, the static pages, published custom
 * CMS pages (never drafts or pages scheduled for later), active category
 * landings, location landings that have at least one public listing, the profiles
 * of sellers that have at least one public listing, and every publicly visible
 * property. Each entry is emitted once per language with
 * `xhtml:link` alternates for bn, en and x-default. Only URLs are written,
 * never titles or free text. Results are cached for 15 minutes and dropped early by {@see self::flush()}.
 */
final class Sitemap
{
    public const DEFAULT_MAX_URLS = 5000;

    public const CACHE_SECONDS = 900;

    private const VERSION_KEY = 'seo:sitemap:version';

    /**
     * Landing kind => the `properties` column that points at that place.
     */
    private const LANDING_COLUMNS = [
        'division' => 'division_id',
        'district' => 'district_id',
        'upazila' => 'upazila_id',
        'area' => 'area_id',
    ];

    public function __construct(private readonly int $maxUrls = self::DEFAULT_MAX_URLS) {}

    /**
     * The sitemap index when there are more URLs than fit in one file, else
     * the single sitemap itself.
     */
    public function root(): string
    {
        return Cache::remember($this->cacheKey('root'), self::CACHE_SECONDS, function (): string {
            $parts = $this->partCount();

            return $parts <= 1 ? $this->urlset(1) : $this->index($parts);
        });
    }

    /**
     * One part of a split sitemap, or null when the part does not exist (or
     * the sitemap is not split).
     */
    public function part(int $number): ?string
    {
        if ($number < 1 || $number > $this->partCount() || $this->partCount() <= 1) {
            return null;
        }

        return Cache::remember($this->cacheKey("part:{$number}"), self::CACHE_SECONDS, fn (): string => $this->urlset($number));
    }

    /**
     * Drop every cached sitemap (all part sizes) so the next request rebuilds
     * it. Called when a listing's public visibility changes; the 15 minute TTL
     * stays as the safety net for anything that does not go through the models
     * (for example a listing lapsing at its expiry time).
     *
     * Cache tags are not available on the database store, so keys carry a
     * version token and a flush simply moves to a new one.
     */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, bin2hex(random_bytes(8)));
    }

    private function cacheKey(string $name): string
    {
        $version = Cache::get(self::VERSION_KEY, '0');

        return "seo:sitemap:{$version}:{$this->maxUrls}:{$name}";
    }

    private function partCount(): int
    {
        return (int) Cache::remember($this->cacheKey('count'), self::CACHE_SECONDS, function (): int {
            $entries = count($this->fixedEntries()) + $this->propertyQuery()->count();

            return max(1, (int) ceil($entries / $this->entriesPerPart()));
        });
    }

    private function languageCount(): int
    {
        return count(Locale::supported());
    }

    /**
     * @return int Entries (one per page, all languages) per sitemap file.
     */
    private function entriesPerPart(): int
    {
        return max(1, intdiv($this->maxUrls, $this->languageCount()));
    }

    private function index(int $parts): string
    {
        $xml = $this->writer();
        $xml->startElement('sitemapindex');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        for ($number = 1; $number <= $parts; $number++) {
            $xml->startElement('sitemap');
            $xml->writeElement('loc', SeoData::absolute("/sitemap-{$number}.xml"));
            $xml->endElement();
        }

        $xml->endElement();

        return $this->finish($xml);
    }

    private function urlset(int $number): string
    {
        $xml = $this->writer();
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');

        $perPart = $this->entriesPerPart();
        $offset = ($number - 1) * $perPart;
        $fixed = $this->fixedEntries();

        $fromFixed = array_slice($fixed, $offset, $perPart);

        foreach ($fromFixed as $entry) {
            $this->writeEntry($xml, $entry['route'], $entry['parameters'], $entry['lastmod']);
        }

        $remaining = $perPart - count($fromFixed);

        if ($remaining > 0) {
            $propertyOffset = max(0, $offset - count($fixed));

            $properties = $this->propertyQuery()
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id')
                ->offset($propertyOffset)
                ->limit($remaining)
                ->cursor();

            foreach ($properties as $property) {
                $this->writeEntry($xml, 'properties.show', ['property' => PropertyUrl::segment($property)], $property->updated_at);
            }
        }

        $xml->endElement();

        return $this->finish($xml);
    }

    /**
     * Pages written for every language: everything except individual properties.
     *
     * @return list<array{route: string, parameters: array<string, string>, lastmod: CarbonInterface|null}>
     */
    private function fixedEntries(): array
    {
        $latest = $this->parseDate(Property::query()->publiclyVisible()->max('properties.updated_at'));

        $entries = [
            ['route' => 'home', 'parameters' => [], 'lastmod' => $latest],
            ['route' => 'properties.index', 'parameters' => [], 'lastmod' => $latest],
        ];

        if (app(MapSettings::class)->enabled()) {
            $entries[] = ['route' => 'map-search', 'parameters' => [], 'lastmod' => null];
        }

        foreach (StaticPages::all() as $route) {
            $entries[] = ['route' => $route, 'parameters' => [], 'lastmod' => null];
        }

        foreach (app(CmsPages::class)->sitemapPages() as $page) {
            $entries[] = ['route' => 'pages.custom.show', 'parameters' => ['slug' => $page['slug']], 'lastmod' => $page['updated_at']];
        }

        $categoryDates = Property::query()->publiclyVisible()
            ->groupBy('properties.category_id')
            ->selectRaw('properties.category_id as group_id, max(properties.updated_at) as last_updated')
            ->pluck('last_updated', 'group_id');

        foreach (PropertyCategory::query()->where('is_active', true)->orderBy('id')->get(['id', 'slug']) as $category) {
            // Empty categories are rendered noindex, so they must not be submitted.
            if (! isset($categoryDates[$category->id])) {
                continue;
            }

            $entries[] = [
                'route' => 'categories.show',
                'parameters' => ['category' => $category->slug],
                'lastmod' => $this->parseDate($categoryDates[$category->id] ?? null),
            ];
        }

        foreach (self::LANDING_COLUMNS as $kind => $column) {
            $dates = Property::query()->publiclyVisible()
                ->whereNotNull("properties.{$column}")
                ->groupBy("properties.{$column}")
                ->selectRaw("properties.{$column} as group_id, max(properties.updated_at) as last_updated")
                ->pluck('last_updated', 'group_id');

            if ($dates->isEmpty()) {
                continue;
            }

            // Landing pages are keyed by slug, so places sharing one slug are a single URL.
            /** @var array<string, CarbonInterface|null> $latestBySlug */
            $latestBySlug = [];

            foreach ($this->placeQuery($kind)->whereIn('id', $dates->keys()->all())->where('is_active', true)->orderBy('id')->get(['id', 'slug']) as $place) {
                $slug = (string) $place->getAttribute('slug');
                $lastmod = $this->parseDate($dates[$place->getKey()] ?? null);
                $current = $latestBySlug[$slug] ?? null;

                if (! array_key_exists($slug, $latestBySlug) || ($lastmod !== null && ($current === null || $lastmod->greaterThan($current)))) {
                    $latestBySlug[$slug] = $lastmod;
                }
            }

            foreach ($latestBySlug as $slug => $lastmod) {
                $entries[] = [
                    'route' => 'locations.show',
                    'parameters' => ['kind' => $kind, 'slug' => (string) $slug],
                    'lastmod' => $lastmod,
                ];
            }
        }

        return [...$entries, ...$this->sellerEntries()];
    }

    /**
     * Profiles of approved sellers with at least one public listing (a profile
     * without one is rendered noindex, so it is not submitted).
     *
     * @return list<array{route: string, parameters: array<string, string>, lastmod: CarbonInterface|null}>
     */
    private function sellerEntries(): array
    {
        $dates = Property::query()->publiclyVisible()
            ->groupBy('properties.user_id')
            ->selectRaw('properties.user_id as group_id, max(properties.updated_at) as last_updated')
            ->pluck('last_updated', 'group_id');

        $entries = [];

        foreach (app(SellerProfile::class)->sellersWithPublicListings()->orderBy('id')->get(['id', 'name']) as $seller) {
            $entries[] = [
                'route' => 'sellers.show',
                'parameters' => ['seller' => SellerUrl::segment($seller)],
                'lastmod' => $this->parseDate($dates[$seller->id] ?? null),
            ];
        }

        return $entries;
    }

    /**
     * @return Builder<Division>|Builder<District>|Builder<Upazila>|Builder<Area>
     */
    private function placeQuery(string $kind): Builder
    {
        return match ($kind) {
            'division' => Division::query(),
            'district' => District::query(),
            'upazila' => Upazila::query(),
            default => Area::query(),
        };
    }

    /**
     * @return Builder<Property>
     */
    private function propertyQuery(): Builder
    {
        return Property::query()->publiclyVisible();
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function writeEntry(XMLWriter $xml, string $route, array $parameters, ?CarbonInterface $lastmod): void
    {
        $locales = Locale::supported();

        foreach ($locales as $locale) {
            $xml->startElement('url');
            $xml->writeElement('loc', SeoData::routeUrl($route, $parameters, $locale));

            if ($lastmod !== null) {
                $xml->writeElement('lastmod', $lastmod->toAtomString());
            }

            foreach ($locales as $alternate) {
                $this->writeAlternate($xml, $alternate, SeoData::routeUrl($route, $parameters, $alternate));
            }

            $this->writeAlternate($xml, 'x-default', SeoData::routeUrl($route, $parameters, Locale::default()));

            $xml->endElement();
        }
    }

    private function writeAlternate(XMLWriter $xml, string $hreflang, string $href): void
    {
        $xml->startElement('xhtml:link');
        $xml->writeAttribute('rel', 'alternate');
        $xml->writeAttribute('hreflang', $hreflang);
        $xml->writeAttribute('href', $href);
        $xml->endElement();
    }

    private function parseDate(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof CarbonInterface ? $value : Carbon::parse((string) $value);
    }

    private function writer(): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');

        return $xml;
    }

    private function finish(XMLWriter $xml): string
    {
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
