<?php

namespace App\Http\Controllers\Public;

use App\Enums\HomeSectionKey;
use App\Http\Controllers\Controller;
use App\Http\Resources\Public\PageSeo;
use App\Http\Resources\Public\PropertyCardResource;
use App\Services\Cms\HomePage;
use App\Services\Cms\SectionFigures;
use App\Services\Map\MapSettings;
use App\Services\PropertySearch;
use App\Services\Search\DiscoveryStats;
use App\Services\Search\FilterOptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The home page: sections as arranged in the admin panel, filled with live listings and counts.
     */
    public function __invoke(
        Request $request,
        HomePage $page,
        PropertySearch $search,
        FilterOptions $options,
        DiscoveryStats $stats,
        MapSettings $map,
        SectionFigures $figures,
    ): Response {
        $sections = [];

        foreach ($page->sections() as $section) {
            if ($section['key'] === HomeSectionKey::Map && ! $map->enabled()) {
                continue;
            }

            if ($section['visible']) {
                $sections[$section['key']->value] = $section;
            }
        }

        ['sections' => $sections, 'counters' => $counters, 'budget' => $budget] = $figures->fill($sections);

        $lists = $options->lists();
        $counts = $stats->categoryCounts();
        $subcategoryCounts = $stats->subcategoryCounts();

        $categories = array_map(fn (array $category): array => [
            'id' => $category['id'],
            'slug' => $category['slug'],
            'icon' => $category['icon'],
            'name' => $category['name'],
            'count' => $counts[$category['id']] ?? 0,
            'subcategories' => array_map(fn (array $subcategory): array => [
                ...$subcategory,
                'count' => $subcategoryCounts[$subcategory['id']] ?? 0,
            ], $category['subcategories']),
        ], $lists['categories']);

        $featured = [];

        if (isset($sections['featured'])) {
            $settings = $sections['featured']['settings'];
            $picked = $settings['mode'] === 'manual' ? $settings['property_ids'] : [];
            $featured = $search->featured([...$picked, ...$stats->featuredIds()], $settings['limit'] ?? 8)->all();
        }

        // Enough extra that the section stays full once the browser leaves out the featured ones.
        $latestLimit = $sections['latest']['settings']['limit'] ?? 8;
        $latest = $search->latest($latestLimit + count($featured))->all();
        // One call for both lists: the viewer's favourites are looked up once.
        $cards = PropertyCardResource::list($request, [...$featured, ...$latest]);
        $areaLimit = $sections['areas']['settings']['limit'] ?? 8;

        $presented = $page->present(array_values($sections));

        return Inertia::render('public/home', [
            'sections' => $presented,
            'counters' => $counters,
            'budget' => $budget,
            'categories' => $categories,
            'featured' => array_slice($cards, 0, count($featured)),
            'latest' => array_slice($cards, count($featured)),
            'latestLimit' => $latestLimit,
            'popularAreas' => $stats->popularAreas($areaLimit),
            'recentAreas' => $stats->recentAreas(),
            'popularDistricts' => $stats->popularDistricts(),
            'publicTotal' => $stats->publicTotal(),
            'options' => $lists,
            'seo' => PageSeo::make(
                title: PageSeo::title(__('discovery.seo.home.title')),
                description: __('discovery.seo.home.description'),
                routeName: 'home',
                jsonLd: $this->jsonLd($presented),
            ),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private function jsonLd(array $sections): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => __('discovery.brand'),
            'url' => url('/'),
        ];

        foreach ($sections as $section) {
            if ($section['key'] === HomeSectionKey::Faq->value && is_array($section['items'] ?? null)) {
                $data['hasPart'] = [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(static fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item['title'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['body']],
                    ], $section['items']),
                ];
            }
        }

        return $data;
    }
}
