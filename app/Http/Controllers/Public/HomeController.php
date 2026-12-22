<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\PageSeo;
use App\Http\Resources\Public\PropertyCardResource;
use App\Services\PropertySearch;
use App\Services\Search\DiscoveryStats;
use App\Services\Search\FilterOptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const LATEST_LIMIT = 8;

    /**
     * The home page: hero search, latest listings, category tiles and popular areas.
     */
    public function __invoke(Request $request, PropertySearch $search, FilterOptions $options, DiscoveryStats $stats): Response
    {
        $lists = $options->lists();
        $counts = $stats->categoryCounts();

        $categories = array_map(fn (array $category): array => [
            'id' => $category['id'],
            'slug' => $category['slug'],
            'icon' => $category['icon'],
            'name' => $category['name'],
            'count' => $counts[$category['id']] ?? 0,
        ], $lists['categories']);

        return Inertia::render('public/home', [
            'categories' => $categories,
            'latest' => PropertyCardResource::collection($search->latest(self::LATEST_LIMIT))->resolve($request),
            'popularAreas' => $stats->popularAreas(),
            'publicTotal' => $stats->publicTotal(),
            'options' => $lists,
            'seo' => PageSeo::make(
                title: PageSeo::title(__('discovery.seo.home.title')),
                description: __('discovery.seo.home.description'),
                routeName: 'home',
                jsonLd: [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => __('discovery.brand'),
                    'url' => url('/'),
                ],
            ),
        ]);
    }
}
