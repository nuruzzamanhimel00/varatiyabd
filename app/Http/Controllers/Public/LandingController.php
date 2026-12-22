<?php

namespace App\Http\Controllers\Public;

use App\Http\Requests\Public\PropertySearchRequest;
use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\Upazila;
use App\Services\PropertySearch;
use App\Services\ReferenceData;
use App\Services\Search\FilterOptions;
use App\Services\Search\PropertyFilters;
use App\Support\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Inertia\Response;

/**
 * Category and location landing pages: the list page with a fixed scope, an
 * H1, a short intro and links to related pages.
 */
class LandingController extends PublicListController
{
    public function __construct(PropertySearch $search, FilterOptions $options, private readonly ReferenceData $reference)
    {
        parent::__construct($search, $options);
    }

    /**
     * `GET /category/{category:slug}`.
     */
    public function category(PropertySearchRequest $request, PropertyCategory $category): Response
    {
        abort_unless($category->is_active, 404);

        $filters = $request->filters()->with(['category' => $category->slug]);
        $name = Localized::name($category) ?? $category->slug;
        $count = $this->search->query(new PropertyFilters(category: $category->slug))->count();

        $related = [];

        foreach ($this->reference->categories() as $other) {
            if ($other['id'] !== $category->id) {
                $related[] = [
                    'label' => Localized::pick($other['name_bn'], $other['name_en']) ?? $other['slug'],
                    'url' => Locale::route('categories.show', ['category' => $other['slug']], false),
                ];
            }
        }

        return $this->renderList(
            $request,
            $filters,
            'categories.show',
            ['category' => $category->slug],
            [
                'title' => __('discovery.landing.category.title', ['category' => $name]),
                'description' => $this->intro('category', $count, ['category' => $name]),
            ],
            [
                'heading' => __('discovery.landing.category.title', ['category' => $name]),
                'intro' => $this->intro('category', $count, ['category' => $name]),
                'related' => array_slice($related, 0, 8),
                'relatedTitle' => __('discovery.landing.relatedCategories'),
            ],
            ['category'],
        );
    }

    /**
     * `GET /location/{kind}/{slug}` where kind is division, district, upazila or area.
     */
    public function location(PropertySearchRequest $request, string $kind, string $slug): Response
    {
        $matches = $this->locationQuery($kind)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $place = $matches->first();

        abort_if($place === null, 404);

        $ids = array_values($matches->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
        $filters = $request->filters()->withLandingLocation(['kind' => $kind, 'ids' => $ids]);
        $name = Localized::name($place) ?? $slug;
        $count = $this->search->query(new PropertyFilters(landingLocation: ['kind' => $kind, 'ids' => $ids]))->count();

        return $this->renderList(
            $request,
            $filters,
            'locations.show',
            ['kind' => $kind, 'slug' => $slug],
            [
                'title' => __('discovery.landing.location.title', ['place' => $name]),
                'description' => $this->intro('location', $count, ['place' => $name]),
            ],
            [
                'heading' => __('discovery.landing.location.title', ['place' => $name]),
                'intro' => $this->intro('location', $count, ['place' => $name]),
                'related' => $this->relatedLocations($kind, $place),
                'relatedTitle' => __('discovery.landing.relatedPlaces'),
            ],
            [$kind],
        );
    }

    /**
     * @return Builder<Division>|Builder<District>|Builder<Upazila>|Builder<Area>
     */
    private function locationQuery(string $kind): Builder
    {
        return match ($kind) {
            'division' => Division::query(),
            'district' => District::query(),
            'upazila' => Upazila::query(),
            default => Area::query(),
        };
    }

    /**
     * Child places (or sibling areas) as links, up to 12.
     *
     * @return list<array{label: string, url: string}>
     */
    private function relatedLocations(string $kind, Model $place): array
    {
        /** @var int $id */
        $id = $place->getKey();

        [$childKind, $rows] = match (true) {
            $kind === 'division' => ['district', $this->reference->districts($id)],
            $kind === 'district' => ['upazila', $this->reference->upazilas($id)],
            $kind === 'upazila' => ['area', $this->reference->areas($id)],
            default => ['area', $this->reference->areas((int) $place->getAttribute('upazila_id'))],
        };

        $links = [];

        foreach ($rows as $row) {
            if ($childKind === 'area' && $kind === 'area' && $row['id'] === $id) {
                continue;
            }

            $links[] = [
                'label' => $this->options->option($row)['name'],
                'url' => Locale::route('locations.show', ['kind' => $childKind, 'slug' => $row['slug']], false),
            ];
        }

        return array_slice($links, 0, 12);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function intro(string $type, int $count, array $replace): string
    {
        return $count > 0
            ? __("discovery.landing.{$type}.intro", [...$replace, 'count' => Localized::number($count)])
            : __("discovery.landing.{$type}.introEmpty", $replace);
    }
}
