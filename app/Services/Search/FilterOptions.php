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
        $categories = [];

        foreach ($this->reference->categories() as $category) {
            $subcategories = [];

            foreach ($category['subcategories'] as $subcategory) {
                $subcategories[] = $this->looseOption($subcategory);
            }

            $categories[] = [
                ...$this->looseOption($category),
                'icon' => $category['icon'],
                'subcategories' => $subcategories,
            ];
        }

        return [
            'categories' => $categories,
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
        $upazilaId = $area === null ? $filters->upazila : $area->upazila_id;
        $upazila = $upazilaId === null ? null : Upazila::query()->find($upazilaId);
        $districtId = $upazila === null ? $filters->district : $upazila->district_id;
        $district = $districtId === null ? null : District::query()->find($districtId);
        $divisionId = $district === null ? $filters->division : $district->division_id;
        $division = $divisionId === null ? null : Division::query()->find($divisionId);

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
     * An option built from a loosely typed (cached, nested) reference row.
     *
     * @param  array<string, mixed>  $row
     * @return array{id: int, slug: string, name: string}
     */
    private function looseOption(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'name' => Localized::pick($row['name_bn'] ?? null, $row['name_en'] ?? null) ?? (string) $row['slug'],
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
