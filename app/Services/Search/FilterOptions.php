<?php

namespace App\Services\Search;

use App\Enums\Furnishing;
use App\Enums\TenantType;
use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Services\ReferenceData;

/**
 * Localised option lists and the resolved names of the current selection,
 * shared by the list, landing, map and home pages.
 */
final class FilterOptions
{
    public function __construct(private readonly ReferenceData $reference) {}

    /**
     * Option lists for the filter form (categories, top level locations, enums).
     *
     * @return array{categories: list<array<string, mixed>>, divisions: list<array{id: int, slug: string, name: string}>, furnishing: list<string>, tenantTypes: list<string>}
     */
    public function lists(): array
    {
        return [
            'categories' => array_map(fn (array $category): array => [
                'id' => $category['id'],
                'slug' => $category['slug'],
                'icon' => $category['icon'],
                'name' => Localized::pick($category['name_bn'], $category['name_en']) ?? $category['slug'],
                'subcategories' => array_map(fn (array $subcategory): array => $this->option($subcategory), $category['subcategories']),
            ], $this->reference->categories()),
            'divisions' => array_map(fn (array $division): array => $this->option($division), $this->reference->divisions()),
            'furnishing' => array_map(fn (Furnishing $case): string => $case->value, Furnishing::cases()),
            'tenantTypes' => array_map(fn (TenantType $case): string => $case->value, TenantType::cases()),
        ];
    }

    /**
     * Names of the selected category and location chain (parents are derived from the deepest selection).
     *
     * @return array{category: array{slug: string, name: string}|null, subcategory: array{slug: string, name: string}|null, division: array{id: int, name: string}|null, district: array{id: int, name: string}|null, upazila: array{id: int, name: string}|null, area: array{id: int, name: string}|null}
     */
    public function selected(PropertyFilters $filters): array
    {
        $category = $filters->category === null ? null : PropertyCategory::query()->where('slug', $filters->category)->first();
        $subcategory = $filters->subcategory === null ? null : PropertySubcategory::query()->where('slug', $filters->subcategory)->first();

        $area = $filters->area === null ? null : Area::query()->find($filters->area);
        $upazila = $area?->upazila_id ?? $filters->upazila;
        $upazila = $upazila === null ? null : Upazila::query()->find($upazila);
        $district = $upazila?->district_id ?? $filters->district;
        $district = $district === null ? null : District::query()->find($district);
        $division = $district?->division_id ?? $filters->division;
        $division = $division === null ? null : Division::query()->find($division);

        return [
            'category' => $category === null ? null : ['slug' => $category->slug, 'name' => Localized::name($category) ?? $category->slug],
            'subcategory' => $subcategory === null ? null : ['slug' => $subcategory->slug, 'name' => Localized::name($subcategory) ?? $subcategory->slug],
            'division' => $this->chainEntry($division),
            'district' => $this->chainEntry($district),
            'upazila' => $this->chainEntry($upazila),
            'area' => $this->chainEntry($area),
        ];
    }

    /**
     * @param  array{id: int, slug: string, name_bn: string, name_en: string}  $row
     * @return array{id: int, slug: string, name: string}
     */
    public function option(array $row): array
    {
        return [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'name' => Localized::pick($row['name_bn'], $row['name_en']) ?? $row['slug'],
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function chainEntry(Division|District|Upazila|Area|null $model): ?array
    {
        return $model === null ? null : ['id' => $model->id, 'name' => Localized::name($model) ?? $model->slug];
    }
}
