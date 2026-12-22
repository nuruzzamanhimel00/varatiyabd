<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\PropertySearchRequest;
use App\Http\Resources\Public\PageSeo;
use App\Http\Resources\Public\PropertyCardResource;
use App\Services\PropertySearch;
use App\Services\Search\FilterOptions;
use App\Services\Search\PropertyFilters;
use App\Support\Locale;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shared rendering of the filtered property list (the main list and the
 * category / location landing pages are the same page with different scope).
 */
abstract class PublicListController extends Controller
{
    public function __construct(
        protected readonly PropertySearch $search,
        protected readonly FilterOptions $options,
    ) {}

    /**
     * @param  array<string, mixed>  $routeParameters
     * @param  array<string, mixed>|null  $landing  H1, intro and related links of a landing page.
     * @param  list<string>  $locked  Filters fixed by the URL (hidden in the filter form).
     * @param  array{title: string, description: string}  $meta
     */
    protected function renderList(
        PropertySearchRequest $request,
        PropertyFilters $filters,
        string $routeName,
        array $routeParameters,
        array $meta,
        ?array $landing = null,
        array $locked = [],
    ): Response {
        $properties = $this->search->paginate($filters)
            ->through(fn ($property): array => PropertyCardResource::make($property)->resolve($request));

        $page = $properties->currentPage();
        $thin = $properties->total() === 0;

        $seo = PageSeo::make(
            title: PageSeo::title($meta['title'].($page > 1 ? __('discovery.seo.pageSuffix', ['page' => $page]) : '')),
            description: $meta['description'],
            routeName: $routeName,
            routeParameters: $routeParameters,
            query: $page > 1 ? ['page' => $page] : [],
            noindex: array_diff_key($filters->toQuery(), array_flip($locked)) !== [] || $thin,
        );

        return Inertia::render('public/properties/index', [
            'properties' => $properties,
            'filters' => $filters->toArray(),
            'selected' => $this->options->selected($filters),
            'options' => $this->options->lists(),
            'landing' => $landing,
            'locked' => $locked,
            'basePath' => Locale::route($routeName, $routeParameters, false),
            'seo' => $seo,
        ]);
    }
}
