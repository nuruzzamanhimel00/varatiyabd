<?php

namespace App\Services\SavedSearches;

use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\SavedSearch;
use App\Models\Upazila;
use App\Services\Search\FilterOptions;
use App\Services\Search\PropertyFilters;
use App\Support\Locale;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Human readable pieces of saved searches: the generated default name and the
 * names the dashboard needs to draw filter chips (looked up in bulk).
 */
final class SavedSearchSummary
{
    private const NAME_LIMIT = 120;

    /** Most pieces joined into a generated name. */
    private const NAME_PARTS = 4;

    public function __construct(private readonly FilterOptions $options) {}

    /**
     * A name such as "Flat · Uttara · ৳10k–15k" built from the criteria, in the current locale.
     *
     * @param  array<string, string|int|float>  $criteria
     */
    public function defaultName(array $criteria): string
    {
        $filters = PropertyFilters::fromArray($criteria);
        $selected = $this->options->selected($filters);

        $parts = array_values(array_filter([
            $selected['subcategory']['name'] ?? $selected['category']['name'] ?? null,
            ($selected['area'] ?? $selected['upazila'] ?? $selected['district'] ?? $selected['division'])['name'] ?? null,
            $this->rentPart($filters),
            $filters->bedrooms === null ? null : $this->text('saved_searches.name.bedrooms', ['count' => Locale::digits($filters->bedrooms)]),
            $filters->q === null ? null : $this->text('saved_searches.name.keyword', ['q' => $filters->q]),
            $filters->hasCenter() && $filters->radius !== null && ($selected['area'] ?? $selected['upazila'] ?? $selected['district'] ?? $selected['division']) === null
                ? $this->text('saved_searches.name.near', ['km' => Locale::digits($filters->radius)])
                : null,
        ]));

        $name = implode(' · ', array_slice($parts, 0, self::NAME_PARTS));

        return mb_substr($name === '' ? $this->text('saved_searches.name.default') : $name, 0, self::NAME_LIMIT);
    }

    /**
     * The selected category / location names of many saved searches with one
     * query per table. Only the deepest selected place is filled in, which is
     * all a chip needs.
     *
     * @param  Collection<int, SavedSearch>  $searches
     * @return array<int, array{category: array{slug: string, name: string}|null, subcategory: array{slug: string, name: string}|null, division: array{id: int, name: string}|null, district: array{id: int, name: string}|null, upazila: array{id: int, name: string}|null, area: array{id: int, name: string}|null}>
     */
    public function selectedFor(Collection $searches): array
    {
        $filters = [];
        $categorySlugs = [];
        $subcategorySlugs = [];
        $placeIds = ['area' => [], 'upazila' => [], 'district' => [], 'division' => []];

        foreach ($searches as $search) {
            $filter = PropertyFilters::fromArray($search->criteria);
            $filters[$search->id] = $filter;

            if ($filter->category !== null) {
                $categorySlugs[] = $filter->category;
            }

            if ($filter->subcategory !== null) {
                $subcategorySlugs[] = $filter->subcategory;
            }

            $deepest = $this->deepestPlace($filter);

            if ($deepest !== null) {
                $placeIds[$deepest['kind']][] = $deepest['id'];
            }
        }

        $categories = $this->names(PropertyCategory::query()->whereIn('slug', $categorySlugs)->get(), 'slug');
        $subcategories = $this->names(PropertySubcategory::query()->whereIn('slug', $subcategorySlugs)->get(), 'slug');
        $areas = $this->names(Area::query()->whereKey($placeIds['area'])->get(), 'id');
        $upazilas = $this->names(Upazila::query()->whereKey($placeIds['upazila'])->get(), 'id');
        $districts = $this->names(District::query()->whereKey($placeIds['district'])->get(), 'id');
        $divisions = $this->names(Division::query()->whereKey($placeIds['division'])->get(), 'id');

        $result = [];

        foreach ($filters as $id => $filter) {
            $categorySlug = $filter->category;
            $subcategorySlug = $filter->subcategory;
            $category = $categorySlug === null ? null : ($categories[$categorySlug] ?? null);
            $subcategory = $subcategorySlug === null ? null : ($subcategories[$subcategorySlug] ?? null);
            $deepest = $this->deepestPlace($filter);

            $result[$id] = [
                'category' => $categorySlug !== null && $category !== null ? ['slug' => $categorySlug, 'name' => $category] : null,
                'subcategory' => $subcategorySlug !== null && $subcategory !== null ? ['slug' => $subcategorySlug, 'name' => $subcategory] : null,
                'division' => $this->place($deepest, 'division', $divisions),
                'district' => $this->place($deepest, 'district', $districts),
                'upazila' => $this->place($deepest, 'upazila', $upazilas),
                'area' => $this->place($deepest, 'area', $areas),
            ];
        }

        return $result;
    }

    /**
     * @return array{kind: string, id: int}|null
     */
    private function deepestPlace(PropertyFilters $filter): ?array
    {
        return match (true) {
            $filter->area !== null => ['kind' => 'area', 'id' => $filter->area],
            $filter->upazila !== null => ['kind' => 'upazila', 'id' => $filter->upazila],
            $filter->district !== null => ['kind' => 'district', 'id' => $filter->district],
            $filter->division !== null => ['kind' => 'division', 'id' => $filter->division],
            default => null,
        };
    }

    /**
     * @param  array{kind: string, id: int}|null  $deepest
     * @param  array<int, string>  $names
     * @return array{id: int, name: string}|null
     */
    private function place(?array $deepest, string $kind, array $names): ?array
    {
        if ($deepest === null || $deepest['kind'] !== $kind || ! isset($names[$deepest['id']])) {
            return null;
        }

        return ['id' => $deepest['id'], 'name' => $names[$deepest['id']]];
    }

    /**
     * Localised names of models, keyed by their `id` or `slug`.
     *
     * @param  EloquentCollection<int, covariant Model>  $models
     * @return array<array-key, string>
     */
    private function names(EloquentCollection $models, string $key): array
    {
        $names = [];

        foreach ($models as $model) {
            $names[$model->getAttribute($key)] = Localized::name($model) ?? (string) $model->getAttribute('slug');
        }

        return $names;
    }

    private function rentPart(PropertyFilters $filters): ?string
    {
        $min = $filters->minRent === null ? null : $this->amount($filters->minRent);
        $max = $filters->maxRent === null ? null : $this->amount($filters->maxRent);

        return match (true) {
            $min !== null && $max !== null => $this->text('saved_searches.name.rent_between', ['min' => $min, 'max' => $max]),
            $min !== null => $this->text('saved_searches.name.rent_from', ['min' => $min]),
            $max !== null => $this->text('saved_searches.name.rent_to', ['max' => $max]),
            default => null,
        };
    }

    /**
     * 10000 becomes "10k" / "১০ হাজার"; amounts that are not whole thousands keep every digit.
     */
    private function amount(int $taka): string
    {
        if ($taka >= 1000 && $taka % 1000 === 0) {
            return Locale::digits((string) intdiv($taka, 1000)).$this->text('saved_searches.name.thousand_suffix');
        }

        return Locale::digits(number_format($taka));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        $text = __($key, $replace);

        return is_string($text) ? $text : $key;
    }
}
